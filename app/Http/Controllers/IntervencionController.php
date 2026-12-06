<?php

namespace App\Http\Controllers;

use App\Http\Requests\IntervencionRequest;
use App\Models\Alumno;
use App\Models\BitacoraAcceso;
use App\Models\Intervencion;
use App\Models\PlanIntervencion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Intervenciones de tutoría: lista, registrar, editar y eliminar en una sola vista. */
class IntervencionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'in:'.implode(',', array_keys(Intervencion::TIPOS))],
            'seguimiento' => ['nullable', 'in:pendiente'],
            'alumno' => ['nullable', 'integer'],
            'nuevo' => ['nullable', 'boolean'],
        ]);

        $base = Intervencion::query()->whereHas('alumno', fn ($a) => $a->visiblesPara($user));

        $resumen = [
            'mes' => (clone $base)->whereBetween('fecha', [now()->startOfMonth(), now()->endOfMonth()])->count(),

            'proximos' => (clone $base)->whereBetween('fecha_seguimiento', [today(), today()->addDays(7)])->count(),
            'con_plan' => (clone $base)->whereNotNull('plan_intervencion_id')->count(),
            'total' => (clone $base)->count(),
        ];

        $intervenciones = (clone $base)
            ->with(['alumno.carrera', 'tutor', 'plan.prediccion.corte.periodo'])
            ->when($filtros['q'] ?? null, fn ($q, $t) => $q->whereHas('alumno', fn ($a) => $a->where(fn ($w) => $w->where('nombre', 'like', "%{$t}%")->orWhere('matricula', 'like', "%{$t}%"))))
            ->when($filtros['tipo'] ?? null, fn ($q, $t) => $q->where('tipo', $t))
            ->when($filtros['seguimiento'] ?? null, fn ($q) => $q->where('fecha_seguimiento', '>=', today()))
            ->latest('fecha')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // Para el formulario: alumnos visibles y sus planes de intervención vigentes
        $alumnos = Alumno::visiblesPara($user)->orderBy('nombre')->get(['id', 'nombre', 'matricula']);
        $planes = PlanIntervencion::query()
            ->with('prediccion.corte.periodo')
            ->whereHas('prediccion', fn ($p) => $p->whereIn('alumno_id', $alumnos->pluck('id')))
            ->where('estado', '!=', 'descartado')
            ->latest()
            ->get();

        // Si viene desde la ficha del alumno, el formulario se abre solo con el alumno elegido
        $alumnoInicial = ($filtros['nuevo'] ?? false) ? $alumnos->firstWhere('id', $filtros['alumno'] ?? null) : null;
        $abrirNueva = (bool) ($filtros['nuevo'] ?? false);

        return view('intervenciones.index', compact('intervenciones', 'resumen', 'filtros', 'alumnos', 'planes', 'alumnoInicial', 'abrirNueva'));
    }

    /** Atajo desde el menú y la ficha: abre la lista con el formulario listo. */

    public function create(Request $request): RedirectResponse
    {
        return redirect()->route('intervenciones.index', array_filter([
            'nuevo' => 1,
            'alumno' => $request->integer('alumno') ?: null,
        ]));
    }

    public function store(IntervencionRequest $request): RedirectResponse
    {
        $intervencion = Intervencion::create([...$request->validated(), 'tutor_id' => $request->user()->id]);
        BitacoraAcceso::registrar('registrar_intervencion', $intervencion->alumno_id);

        return redirect()->route('intervenciones.index')->with('ok', 'Intervención registrada.');
    }

    public function update(IntervencionRequest $request, Intervencion $intervencion): RedirectResponse
    {
        $intervencion->update([
            ...$request->validated(),
            'siguio_recomendacion' => $request->filled('plan_intervencion_id') ? $request->validated('siguio_recomendacion') : null,
        ]);

        return back()->with('ok', 'Intervención actualizada.');
    }

    public function destroy(Intervencion $intervencion): RedirectResponse
    {
        Gate::authorize('delete', $intervencion);
        $intervencion->delete();

        return back()->with('ok', 'Intervención eliminada.');

    }
}
