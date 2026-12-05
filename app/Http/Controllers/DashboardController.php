<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Carrera;
use App\Models\Corte;
use App\Models\Intervencion;
use App\Models\ModeloIa;
use App\Models\Prediccion;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $corte = Corte::actual();
        $modelo = ModeloIa::activo();

        // El coordinador solo ve su carrera; el admin puede filtrar
        $carreraId = $user->rol === 'coordinador' ? $user->carrera_id : ($request->integer('carrera') ?: null);
        $carreras = Carrera::where('activa', true)->orderBy('clave')->get();

        $alumnos = Alumno::query()->when($carreraId, fn ($q) => $q->where('carrera_id', $carreraId));

        $predicciones = Prediccion::query()
            ->where('corte_id', $corte?->id ?? 0)
            ->where('modelo_ia_id', $modelo?->id ?? 0)
            ->whereIn('alumno_id', (clone $alumnos)->select('id'));

        $total = (clone $alumnos)->count();
        $alto = (clone $predicciones)->where('nivel', 'alto')->count();
        $medio = (clone $predicciones)->where('nivel', 'medio')->count();

        $intervencionesMes = Intervencion::query()
            ->whereIn('alumno_id', (clone $alumnos)->select('id'))
            ->whereBetween('fecha', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        $porSemestre = (clone $alumnos)
            ->join('predicciones', 'predicciones.alumno_id', '=', 'alumnos.id')
            ->where('predicciones.corte_id', $corte?->id ?? 0)
            ->where('predicciones.modelo_ia_id', $modelo?->id ?? 0)
            ->where('predicciones.nivel', 'alto')
            ->selectRaw('alumnos.semestre, COUNT(*) as total')
            ->groupBy('alumnos.semestre')
            ->orderBy('alumnos.semestre')
            ->pluck('total', 'semestre');

        $inicioPeriodo = $corte?->periodo->fecha_inicio;
        $sinIntervencion = (clone $alumnos)
            ->with(['carrera', 'prediccionActual'])
            ->whereHas('predicciones', fn ($q) => $q->where('corte_id', $corte?->id ?? 0)->where('nivel', 'alto'))
            ->whereDoesntHave('intervenciones', fn ($q) => $q->when($inicioPeriodo, fn ($w) => $w->where('fecha', '>=', $inicioPeriodo)))
            ->get()
            ->sortByDesc(fn ($a) => $a->prediccionActual?->probabilidad)
            ->take(5);

        return view('dashboard.index', compact(
            'carreraId', 'carreras', 'total', 'alto', 'medio', 'intervencionesMes', 'porSemestre', 'sinIntervencion'
        ));
    }
}
