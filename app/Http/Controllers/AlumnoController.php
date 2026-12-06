<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\BitacoraAcceso;
use App\Models\Corte;
use App\Models\ModeloIa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Vista de tutoría: lista de alumnos por riesgo y ficha del alumno. */
class AlumnoController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $corte = Corte::actual();
        $modelo = ModeloIa::activo();

        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'semestre' => ['nullable', 'integer', 'between:1,12'],
            'nivel' => ['nullable', 'in:alto,medio,bajo'],
        ]);

        $alumnos = Alumno::query()
            ->select('alumnos.*', 'p.probabilidad as prob_actual', 'p.nivel as nivel_actual')
            ->leftJoin('predicciones as p', function ($join) use ($corte, $modelo) {
                $join->on('p.alumno_id', '=', 'alumnos.id')
                    ->where('p.corte_id', '=', $corte?->id ?? 0)
                    ->where('p.modelo_ia_id', '=', $modelo?->id ?? 0);
            })
            ->with(['carrera', 'asignacionVigente.tutor'])
            // R13: alcance según el rol
            ->when($user->rol === 'tutor', fn ($q) => $q->whereHas('asignacionVigente', fn ($a) => $a->where('tutor_id', $user->id)))
            ->when($user->rol === 'coordinador', fn ($q) => $q->where('alumnos.carrera_id', $user->carrera_id))
            ->when($filtros['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('alumnos.nombre', 'like', "%{$t}%")->orWhere('alumnos.matricula', 'like', "%{$t}%")))
            ->when($filtros['semestre'] ?? null, fn ($q, $s) => $q->where('alumnos.semestre', $s))
            ->when($filtros['nivel'] ?? null, fn ($q, $n) => $q->where('p.nivel', $n))
            ->orderByDesc('p.probabilidad')
            ->orderBy('alumnos.nombre')
            ->paginate(15)
            ->withQueryString();

        return view('alumnos.index', compact('alumnos', 'filtros'));
    }

    public function show(Request $request, Alumno $alumno): View
    {
        Gate::authorize('view', $alumno);
        BitacoraAcceso::registrar('ver_ficha', $alumno->id);

        $alumno->load([
            'carrera',
            'asignacionVigente.tutor',
            'registroActual',
            'prediccionActual.factores',
            'prediccionActual.contrafactuales.cambios',
            'prediccionActual.modelo',
            'prediccionActual.planes.recomendaciones.factor',
            'prediccionActual.planes.recomendaciones.contrafactual',
            'predicciones' => fn ($q) => $q->with('corte.periodo')->orderBy('corte_id'),
            'intervenciones' => fn ($q) => $q->with('tutor')->latest('fecha'),
        ]);

        $tabs = [
            'resumen' => 'Resumen',
            'porque' => '¿Por qué está en riesgo?',
            'escenarios' => '¿Qué pasaría si…?',
            'plan' => 'Plan de intervención',
            'historial' => 'Historial',
        ];
        $tab = array_key_exists((string) $request->query('tab'), $tabs) ? $request->query('tab') : 'resumen';

        $prediccion = $alumno->prediccionActual;
        $anterior = $alumno->predicciones->count() > 1 ? $alumno->predicciones->slice(-2, 1)->first() : null;
        $cambio = $prediccion && $anterior ? (int) round(($prediccion->probabilidad - $anterior->probabilidad) * 100) : null;

        return view('alumnos.show', compact('alumno', 'tabs', 'tab', 'prediccion', 'cambio'));
    }
}
