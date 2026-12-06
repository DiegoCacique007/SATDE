<?php

namespace App\Http\Controllers;

use App\Models\Carrera;
use App\Models\Corte;
use App\Models\ModeloIa;
use App\Models\Prediccion;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Panel de equidad: ¿el sistema alerta de forma pareja a todos los grupos de alumnos?
 *
 * Las variables protegidas solo se usan aquí y siempre en conjunto: nunca se muestra
 * un alumno, y los grupos con menos de MINIMO alumnos no se muestran para proteger su privacidad.
 */
class EquidadController extends Controller
{
    public const MINIMO = 5;          // tamaño mínimo de grupo para mostrarlo
    public const REGLA_80 = 0.80;     // razón mínima entre tasas de alerta (regla de las cuatro quintas partes)
    public const LIMITE_RECALL = 0.10; // diferencia máxima de recall entre grupos (criterio del proyecto)
    public const MUESTRA_CHICA = 30;   // con grupos menores, un solo alumno mueve mucho el resultado

    public function index(Request $request): View
    {
        $user = $request->user();
        $modelo = ModeloIa::activo();
        $carreraId = $user->rol === 'coordinador' ? $user->carrera_id : ($request->integer('carrera') ?: null);
        $carreras = Carrera::where('activa', true)->orderBy('clave')->get();

        $cortes = Corte::with('periodo')
            ->whereIn('id', Prediccion::where('modelo_ia_id', $modelo?->id ?? 0)->distinct()->pluck('corte_id'))
            ->get()
            ->sortByDesc(fn ($c) => $c->periodo->fecha_inicio?->format('Ymd').sprintf('%02d', $c->numero))
            ->values();
        $corte = $cortes->firstWhere('id', $request->integer('corte')) ?? $cortes->firstWhere('es_actual', true) ?? $cortes->first();

        $filas = $corte && $modelo ? $this->filas($corte, $modelo, $carreraId) : collect();
        $referencia = $corte?->fecha_corte ?? now();

        $variables = [
            'genero' => ['Género', fn ($f) => match ($f->genero) { 'M' => 'Mujer', 'H' => 'Hombre', 'O' => 'Otro', default => null }],
            'edad' => ['Edad', fn ($f) => $this->rangoEdad($f->fecha_nacimiento, $referencia)],
            'foraneo' => ['Lugar de origen', fn ($f) => $f->foraneo === null ? null : ($f->foraneo ? 'Foráneo' : 'Local')],
            'escolaridad' => ['Escolaridad de los padres', fn ($f) => $f->escolaridad_padres ?: null],
        ];

        $auditoria = collect($variables)->map(fn ($v) => $this->auditar($filas, $v[0], $v[1]));

        $resumen = [
            'evaluados' => $filas->count(),
            'con_datos' => $filas->whereNotNull('con_datos')->count(),
            'con_desenlace' => $filas->whereNotNull('estado_final')->count(),
            'revisar' => $auditoria->filter(fn ($a) => $a['revisar'])->count(),
        ];
        $entrenamiento = $modelo?->hiperparametros['equidad'] ?? [];

        return view('equidad.index', compact(
            'modelo', 'cortes', 'corte', 'carreras', 'carreraId', 'auditoria', 'resumen', 'entrenamiento'
        ));
    }

    /** Una fila por alumno con su riesgo y sus datos protegidos (solo para agregar). */
    private function filas(Corte $corte, ModeloIa $modelo, ?int $carreraId): Collection
    {
        return DB::table('predicciones as p')
            ->join('alumnos as a', 'a.id', '=', 'p.alumno_id')
            ->join('registros_academicos as r', 'r.id', '=', 'p.registro_academico_id')
            ->leftJoin('alumnos_datos_sensibles as s', 's.alumno_id', '=', 'p.alumno_id')
            ->where('p.corte_id', $corte->id)
            ->where('p.modelo_ia_id', $modelo->id)
            ->whereNull('a.deleted_at')
            ->when($carreraId, fn ($q, $c) => $q->where('a.carrera_id', $c))
            ->get(['p.probabilidad', 'p.nivel', 'r.estado_final', 's.genero', 's.fecha_nacimiento',
                's.foraneo', 's.escolaridad_padres', 's.alumno_id as con_datos']);
    }

    private function rangoEdad(?string $nacimiento, Carbon $referencia): ?string
    {
        if (! $nacimiento) {
            return null;
        }
        $edad = (int) floor(abs(Carbon::parse($nacimiento)->diffInYears($referencia)));

        return match (true) {
            $edad <= 20 => '20 años o menos',
            $edad <= 24 => '21 a 24 años',
            default => '25 años o más',
        };
    }

    /** Métricas por grupo y las dos pruebas de equidad para una variable. */
    private function auditar(Collection $filas, string $nombre, callable $grupoDe): array
    {
        $grupos = $filas->groupBy(fn ($f) => $grupoDe($f) ?? 'Sin dato')
            ->map(function (Collection $g, string $grupo) {
                $enRiesgo = $g->where('nivel', '!=', 'bajo')->count();
                $desertores = $g->where('estado_final', 'abandono');
                $detectados = $desertores->where('nivel', '!=', 'bajo')->count();

                return [
                    'grupo' => $grupo,
                    'n' => $g->count(),
                    'visible' => $g->count() >= self::MINIMO,
                    'tasa' => $g->count() ? $enRiesgo / $g->count() : 0,
                    'promedio' => $g->avg('probabilidad'),
                    'desertores' => $desertores->count(),
                    'recall' => $desertores->count() >= self::MINIMO ? $detectados / $desertores->count() : null,
                ];
            })
            ->sortBy('grupo')
            ->values();

        $comparables = $grupos->where('visible', true)->where('grupo', '!=', 'Sin dato');
        $tasas = $comparables->pluck('tasa');
        $razon = $comparables->count() > 1 && $tasas->max() > 0 ? $tasas->min() / $tasas->max() : null;
        $recalls = $comparables->pluck('recall')->filter(fn ($r) => $r !== null);
        $brecha = $recalls->count() > 1 ? $recalls->max() - $recalls->min() : null;

        $revisar = ($razon !== null && $razon < self::REGLA_80) || ($brecha !== null && $brecha > self::LIMITE_RECALL);

        return [
            'nombre' => $nombre,
            'grupos' => $grupos,
            'razon' => $razon,
            'brecha_recall' => $brecha,
            'comparables' => $comparables->count(),
            'revisar' => $revisar,
            ...$this->explicar($comparables, $razon, $brecha, $revisar),
        ];
    }

    /** Veredicto y explicación en palabras sencillas para el coordinador. */
    private function explicar(Collection $comparables, ?float $razon, ?float $brecha, bool $revisar): array
    {
        if ($comparables->count() < 2) {
            return [
                'veredicto' => 'sin_datos',
                'mensaje' => 'Hay muy pocos alumnos en cada grupo para comparar sin exponer a nadie.',
                'muestra_chica' => false,
            ];
        }

        $mas = $comparables->sortByDesc('tasa')->first();
        $menos = $comparables->sortBy('tasa')->first();
        $fraccion = fn ($g) => round($g['tasa'] * $g['n']).' de '.$g['n'].' ('.round($g['tasa'] * 100).' %)';

        if (! $revisar) {
            $mensaje = 'El sistema marca en riesgo a proporciones parecidas en todos los grupos: '
                .$comparables->map(fn ($g) => mb_strtolower($g['grupo']).' '.round($g['tasa'] * 100).' %')->implode(', ').'.';
        } elseif ($menos['tasa'] == 0) {
            $mensaje = "Solo hay alumnos en riesgo en el grupo «{$mas['grupo']}» ({$fraccion($mas)}); en «{$menos['grupo']}» no hay ninguno.";
        } else {
            $veces = $mas['tasa'] / $menos['tasa'];
            $cuanto = $veces >= 1.9 ? 'unas '.round($veces, 1).' veces más' : 'más';
            $mensaje = "«{$mas['grupo']}» recibe {$cuanto} alertas que «{$menos['grupo']}»: {$fraccion($mas)} contra {$fraccion($menos)}.";
        }

        if ($brecha !== null) {
            $conRecall = $comparables->filter(fn ($g) => $g['recall'] !== null);
            $mejor = $conRecall->sortByDesc('recall')->first();
            $peor = $conRecall->sortBy('recall')->first();
            $mensaje .= $brecha > self::LIMITE_RECALL
                ? " De quienes sí abandonaron, detectó al ".round($mejor['recall'] * 100)." % en «{$mejor['grupo']}» pero solo al ".round($peor['recall'] * 100)." % en «{$peor['grupo']}»."
                : ' De quienes sí abandonaron, detectó a una proporción parecida en cada grupo.';
        }

        return [
            'veredicto' => $revisar ? 'revisar' : 'parejo',
            'mensaje' => $mensaje,
            'muestra_chica' => $comparables->min('n') < self::MUESTRA_CHICA,
        ];
    }
}
