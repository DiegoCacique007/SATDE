<?php

namespace App\Services;

use App\Models\Alumno;

/**
 * Lee un CSV del sistema escolar, traduce sus columnas con el perfil de importación
 * y valida cada fila. No guarda nada: solo devuelve filas válidas y errores.
 */
class ImportadorCsv
{
    /** campo de SATDE => [etiqueta, obligatorio, tipo, mínimo, máximo] */
    public const CAMPOS = [
        'matricula' => ['Matrícula', true, 'texto', null, null],
        'promedio_general' => ['Promedio general', false, 'decimal', 0, 10],
        'materias_inscritas' => ['Materias inscritas', false, 'entero', 0, 20],
        'materias_aprobadas' => ['Materias aprobadas', false, 'entero', 0, 20],
        'materias_reprobadas' => ['Materias reprobadas', false, 'entero', 0, 20],
        'creditos_aprobados' => ['Créditos aprobados', false, 'entero', 0, 500],
        'asistencia_pct' => ['Asistencia (%)', false, 'entero', 0, 100],
        'asesorias_horas' => ['Asesorías (h/semana)', false, 'entero', 0, 40],
        'accesos_plataforma' => ['Accesos a la plataforma', false, 'entero', 0, 65535],
        'adeudo_colegiatura' => ['Adeudo de colegiatura', false, 'booleano', null, null],
        'meses_adeudo' => ['Meses de adeudo', false, 'entero', 0, 24],
        'beca' => ['Beca', false, 'booleano', null, null],
        'trabaja_horas_semana' => ['Horas de trabajo por semana', false, 'entero', 0, 60],
        'estado_final' => ['Estado final (solo histórico)', false, 'estado', null, null],
    ];

    private const VERDADERO = ['1', 'si', 'sí', 's', 'true', 'verdadero', 'x', 'yes'];
    private const FALSO = ['0', 'no', 'n', 'false', 'falso', ''];
    private const ESTADOS = ['abandono', 'inscrito', 'egresado'];

    /**
     * @param  array<string,string>  $mapeo  columna del archivo => campo de SATDE (vacío = mismos nombres)
     * @return array{encabezados: list<string>, filas: list<array>, errores: list<array{fila:int,columna:?string,mensaje:string}>}
     */
    public function analizar(string $ruta, array $mapeo, string $tipo): array
    {
        $lineas = $this->leer($ruta);
        $encabezados = array_map(fn ($h) => trim($h), array_shift($lineas) ?? []);

        // Índice de columna del archivo para cada campo de SATDE
        $mapeoNormal = [];
        foreach ($mapeo ?: array_combine(array_keys(self::CAMPOS), array_keys(self::CAMPOS)) as $columna => $campo) {
            $mapeoNormal[mb_strtoupper(trim($columna))] = $campo;
        }
        $indices = [];
        foreach ($encabezados as $i => $encabezado) {
            if (isset($mapeoNormal[mb_strtoupper($encabezado)])) {
                $indices[$mapeoNormal[mb_strtoupper($encabezado)]] = $i;
            }
        }

        if (! isset($indices['matricula'])) {
            return ['encabezados' => $encabezados, 'filas' => [], 'errores' => [
                ['fila' => 1, 'columna' => null, 'mensaje' => 'No se encontró la columna de matrícula. Revisa el perfil de importación.'],
            ]];
        }

        $alumnos = Alumno::pluck('id', 'matricula')->mapWithKeys(fn ($id, $m) => [mb_strtoupper($m) => $id]);
        $filas = [];
        $errores = [];
        $vistas = [];

        foreach ($lineas as $n => $valores) {
            $numFila = $n + 2; // +1 por el encabezado y +1 porque las filas empiezan en 1
            if (count(array_filter($valores, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue; // fila vacía
            }

            $erroresFila = [];
            $datos = [];

            foreach (self::CAMPOS as $campo => [$etiqueta, $obligatorio, $tipoCampo, $min, $max]) {
                if (! isset($indices[$campo])) {
                    continue;
                }
                $crudo = trim((string) ($valores[$indices[$campo]] ?? ''));

                if ($crudo === '') {
                    if ($obligatorio) {
                        $erroresFila[] = [$campo, "$etiqueta vacía"];
                    }
                    continue;
                }

                [$valor, $error] = $this->convertir($crudo, $tipoCampo, $min, $max, $etiqueta);
                if ($error) {
                    $erroresFila[] = [$campo, $error];
                } else {
                    $datos[$campo] = $valor;
                }
            }

            // Reglas que combinan varios campos
            $matricula = mb_strtoupper($datos['matricula'] ?? '');
            if ($matricula !== '') {
                if (! isset($alumnos[$matricula])) {
                    $erroresFila[] = ['matricula', "La matrícula $matricula no está registrada en Alumnos"];
                } elseif (isset($vistas[$matricula])) {
                    $erroresFila[] = ['matricula', "Matrícula $matricula repetida (ya viene en la fila {$vistas[$matricula]})"];
                } else {
                    $vistas[$matricula] = $numFila;
                }
            }

            $aprobadas = $datos['materias_aprobadas'] ?? 0;
            $reprobadas = $datos['materias_reprobadas'] ?? 0;
            $datos['materias_inscritas'] ??= $aprobadas + $reprobadas;
            if ($aprobadas + $reprobadas > $datos['materias_inscritas']) {
                $erroresFila[] = ['materias_inscritas', 'Aprobadas más reprobadas supera las materias inscritas'];
            }
            if (empty($datos['adeudo_colegiatura'])) {
                $datos['meses_adeudo'] = 0;
            }
            if ($tipo === 'historico' && empty($datos['estado_final'])) {
                $erroresFila[] = ['estado_final', 'Una carga histórica necesita el estado final de cada alumno'];
            }
            if ($tipo !== 'historico') {
                unset($datos['estado_final']);
            }

            if ($erroresFila) {
                foreach ($erroresFila as [$columna, $mensaje]) {
                    $errores[] = ['fila' => $numFila, 'columna' => $columna, 'mensaje' => $mensaje];
                }
                continue;
            }

            $datos['alumno_id'] = $alumnos[$matricula];
            unset($datos['matricula']);
            $filas[] = ['fila' => $numFila, 'matricula' => $matricula] + $datos;
        }

        return compact('encabezados', 'filas', 'errores');
    }

    /** Lee el CSV detectando separador (coma o punto y coma) y codificación de Excel. */
    private function leer(string $ruta): array
    {
        $contenido = file_get_contents($ruta);
        $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido); // BOM de Excel
        if (! mb_check_encoding($contenido, 'UTF-8')) {
            $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252');
        }

        $primera = strtok($contenido, "\n");
        $separador = substr_count($primera, ';') > substr_count($primera, ',') ? ';' : ',';

        $lineas = [];
        foreach (preg_split('/\r\n|\n|\r/', trim($contenido)) as $linea) {
            $lineas[] = str_getcsv($linea, $separador, '"', '\\');
        }

        return $lineas;
    }

    /** @return array{0: mixed, 1: ?string} [valor, error] */
    private function convertir(string $crudo, string $tipo, ?int $min, ?int $max, string $etiqueta): array
    {
        switch ($tipo) {
            case 'texto':
                return [$crudo, null];

            case 'entero':
            case 'decimal':
                $numero = str_replace(',', '.', $crudo);
                if (! is_numeric($numero)) {
                    return [null, "$etiqueta no es un número ($crudo)"];
                }
                $numero = $tipo === 'entero' ? (int) round((float) $numero) : round((float) $numero, 2);
                if ($numero < $min || $numero > $max) {
                    return [null, "$etiqueta fuera de rango ($crudo; debe estar entre $min y $max)"];
                }
                return [$numero, null];

            case 'booleano':
                $texto = mb_strtolower($crudo);
                if (in_array($texto, self::VERDADERO, true)) {
                    return [true, null];
                }
                if (in_array($texto, self::FALSO, true)) {
                    return [false, null];
                }
                return [null, "$etiqueta debe ser sí o no ($crudo)"];

            case 'estado':
                $texto = mb_strtolower($crudo);
                return in_array($texto, self::ESTADOS, true)
                    ? [$texto, null]
                    : [null, "$etiqueta debe ser abandono, inscrito o egresado ($crudo)"];
        }

        return [null, "Tipo de dato desconocido para $etiqueta"];
    }
}
