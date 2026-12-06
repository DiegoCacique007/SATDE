<?php

namespace App\Services;

use App\Models\Alerta;
use App\Models\Configuracion;
use App\Models\Corte;
use App\Models\EjecucionModelo;
use App\Models\ModeloIa;
use App\Models\Periodo;
use App\Models\Prediccion;
use App\Models\RegistroAcademico;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Puente con el microservicio de IA (Python).
 * Privacidad: al servicio solo viajan el código anónimo y los datos académicos.
 */
class ServicioIa
{
    private const LOTE = 50;

    private const CAMPOS_REGISTRO = [
        'promedio_general', 'materias_inscritas', 'materias_aprobadas', 'materias_reprobadas',
        'adeudo_colegiatura', 'meses_adeudo', 'beca',

    ];

    private function cliente(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('services.satde_ia.url'), '/'))
            ->withHeaders(['X-Api-Key' => config('services.satde_ia.clave')])
            ->acceptJson()
            ->timeout((int) config('services.satde_ia.timeout', 300));
    }

    /** Estado del servicio: null si no responde. */
    public function salud(): ?array
    {
        try {
            $respuesta = Http::timeout(3)->get(rtrim(config('services.satde_ia.url'), '/').'/salud');
            return $respuesta->successful() ? $respuesta->json() : null;
        } catch (ConnectionException) {
            return null;
        }
    }

    /** Registra (o actualiza) en modelos_ia el modelo que tiene cargado el servicio. */
    public function registrarModelo(): ModeloIa
    {
        $info = $this->cliente()->get('/modelo')->throw()->json();

        return ModeloIa::updateOrCreate(['version' => $info['version']], [
            'algoritmo' => $info['algoritmo'],
            'hiperparametros' => [
                ...$info['hiperparametros'],
                'umbral' => $info['umbral'],
                'equidad' => $info['equidad'],

            ],
            'f1' => $info['f1'],
            'recall_abandono' => $info['recall_abandono'],
            'auc' => $info['auc'],
            'registros_entrenamiento' => $info['registros_entrenamiento'],
            'archivo' => 'ia/modelos/'.$info['archivo'],
            'hash_archivo' => $info['hash_archivo'],
            'entrenado_en' => $info['entrenado_en'],
        ]);
    }

    /** Deja un solo modelo activo y ajusta el umbral de riesgo medio al umbral del modelo. */
    public function activar(ModeloIa $modelo): void
    {
        DB::transaction(function () use ($modelo) {
            ModeloIa::where('activo', true)->update(['activo' => false]);
            $modelo->update(['activo' => true]);

            if ($umbral = $modelo->hiperparametros['umbral'] ?? null) {
                Configuracion::updateOrCreate(['clave' => 'umbral_medio'], ['valor' => (float) $umbral]);
            }
        });
    }

    /** Calcula el riesgo de todos los alumnos de un corte con el modelo activo. */
    public function ejecutar(Corte $corte, ModeloIa $modelo, ?User $user): EjecucionModelo
    {
        $ejecucion = EjecucionModelo::create([
            'modelo_ia_id' => $modelo->id,
            'corte_id' => $corte->id,
            'user_id' => $user?->id,
            'estado' => 'procesando',

            'iniciada_en' => now(),
        ]);

        try {
            $ya = Prediccion::where('corte_id', $corte->id)->where('modelo_ia_id', $modelo->id)->pluck('alumno_id');
            $registros = RegistroAcademico::with('alumno.asignacionVigente')
                ->where('corte_id', $corte->id)
                ->whereNotIn('alumno_id', $ya)
                ->whereHas('alumno')
                ->get();
            $anteriores = $this->registrosSemestreAnterior($corte);

            $procesados = 0;
            $omitidos = [];
            $errores = [];

            foreach ($registros->chunk(self::LOTE) as $lote) {
                $porCodigo = $lote->keyBy(fn ($r) => $r->alumno->codigo_anonimo);
                $respuesta = $this->cliente()->post('/predecir', [
                    'escenarios' => true,
                    'alumnos' => $porCodigo->map(fn ($r, $codigo) => [
                        'codigo' => $codigo,
                        'alumno' => $r->alumno->only('promedio_bachillerato', 'puntaje_admision', 'tipo_ingreso'),
                        'actual' => $this->datosRegistro($r),
                        'anterior' => ($previo = $anteriores->get($r->alumno_id)) ? $this->datosRegistro($previo) : null,
                    ])->values()->all(),
                ])->throw()->json();

                foreach ($respuesta['resultados'] as $resultado) {
                    $registro = $porCodigo->get($resultado['codigo']);
                    if ($registro) {
                        $this->guardar($resultado, $registro, $corte, $modelo, $ejecucion);

                        $procesados++;
                    }
                }
                $omitidos = [...$omitidos, ...$respuesta['omitidos']];
                $errores = [...$errores, ...$respuesta['errores']];
                $ejecucion->update(['alumnos_procesados' => $procesados]);
            }

            $ejecucion->update([
                'estado' => 'terminada',
                'alumnos_procesados' => $procesados,
                'terminada_en' => now(),
                'mensaje_error' => $this->resumen($registros->count(), $procesados, $omitidos, $errores),
            ]);
        } catch (Throwable $e) {
            $ejecucion->update([
                'estado' => 'fallida',
                'terminada_en' => now(),
                'mensaje_error' => Str::limit($e->getMessage(), 1000),
            ]);
        }

        return $ejecucion->fresh();
    }

    private function datosRegistro(RegistroAcademico $registro): array
    {
        $datos = $registro->only(self::CAMPOS_REGISTRO);
        $datos['promedio_general'] = $registro->promedio_general !== null ? (float) $registro->promedio_general : null;
        $datos['adeudo_colegiatura'] = (int) $registro->adeudo_colegiatura;
        $datos['beca'] = (int) $registro->beca;


        return $datos;
    }

    /** Último corte del periodo anterior: sirve como "semestre anterior" para el modelo. */
    private function registrosSemestreAnterior(Corte $corte): Collection
    {
        $periodo = $corte->periodo;
        $anterior = Periodo::where('fecha_inicio', '<', $periodo->fecha_inicio)->orderByDesc('fecha_inicio')->first();
        $ultimoCorte = $anterior?->cortes()->reorder()->orderByDesc('numero')->first();

        return $ultimoCorte
            ? RegistroAcademico::where('corte_id', $ultimoCorte->id)->get()->keyBy('alumno_id')
            : collect();
    }

    private function guardar(array $r, RegistroAcademico $registro, Corte $corte, ModeloIa $modelo, EjecucionModelo $ejecucion): void
    {
        DB::transaction(function () use ($r, $registro, $corte, $modelo, $ejecucion) {
            $prediccion = Prediccion::create([
                'alumno_id' => $registro->alumno_id,
                'corte_id' => $corte->id,
                'registro_academico_id' => $registro->id,
                'modelo_ia_id' => $modelo->id,
                'ejecucion_modelo_id' => $ejecucion->id,
                'probabilidad' => $r['probabilidad'],
                'nivel' => Prediccion::nivelPara($r['probabilidad']),
                'valor_base' => $r['valor_base'],
            ]);

            foreach ($r['factores'] as $f) {
                $prediccion->factores()->create([
                    'variable' => Str::limit($f['variable'], 60, ''),

                    'etiqueta' => Str::limit($f['etiqueta'], 80, ''),
                    'valor' => Str::limit($f['valor'], 40, ''),
                    'impacto' => max(min($f['impacto'], 99.9999), -99.9999),
                    'orden' => $f['orden'],
                ]);
            }

            foreach ($r['escenarios'] as $e) {
                $contrafactual = $prediccion->contrafactuales()->create([
                    'titulo' => Str::limit($e['titulo'], 120, ''),
                    'probabilidad_resultante' => $e['probabilidad_resultante'],
                    'es_factible' => true,
                ]);
                foreach ($e['cambios'] as $c) {
                    $contrafactual->cambios()->create($c);
                }
            }

            $this->alertar($prediccion, $registro);
        });
    }

    /** Alerta al tutor si el alumno entra a riesgo alto o su riesgo sube bastante respecto al corte anterior. */
    private function alertar(Prediccion $prediccion, RegistroAcademico $registro): void
    {
        $tutorId = $registro->alumno->asignacionVigente?->tutor_id;
        if (! $tutorId) {
            return;
        }

        $anterior = Prediccion::where('alumno_id', $prediccion->alumno_id)
            ->where('corte_id', '<', $prediccion->corte_id)

            ->orderByDesc('corte_id')->orderByDesc('id')
            ->first();

        $aumento = $anterior ? $prediccion->probabilidad - $anterior->probabilidad : 0;
        $minimoAumento = (float) Configuracion::valor('umbral_aumento_alerta', 0.10);

        [$tipo, $motivo] = match (true) {
            $prediccion->nivel === 'alto' && $anterior?->nivel !== 'alto' => [
                'riesgo_alto',
                "Entró a riesgo alto: {$prediccion->porcentaje()} % de probabilidad de abandono.",
            ],
            $anterior && $aumento >= $minimoAumento => [
                'aumento',
                'Su riesgo subió '.round($aumento * 100)." puntos: de {$anterior->porcentaje()} % a {$prediccion->porcentaje()} %.",
            ],
            default => [null, null],
        };

        if ($tipo) {
            Alerta::create([
                'prediccion_id' => $prediccion->id,
                'prediccion_anterior_id' => $anterior?->id,
                'tutor_id' => $tutorId,
                'tipo' => $tipo,
                'motivo' => $motivo,
            ]);
        }
    }

    private function resumen(int $total, int $procesados, array $omitidos, array $errores): ?string
    {
        if (! $omitidos && ! $errores) {

            return null;
        }
        $partes = ["{$procesados} de {$total} alumnos con predicción."];
        if ($omitidos) {
            $partes[] = count($omitidos).' sin calificaciones todavía (se calcularán en el siguiente corte).';
        }
        foreach (array_slice($errores, 0, 5) as $e) {
            $partes[] = "Error en {$e['codigo']}: {$e['error']}";
        }

        return Str::limit(implode(' ', $partes), 1000);
    }
}
