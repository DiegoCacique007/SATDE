<?php

namespace App\Http\Controllers;

use App\Models\Alerta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Alertas de riesgo en una sola vista: nuevas, vistas o todas. */
class AlertaController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'estado' => ['nullable', 'in:nuevas,vistas,todas'],
            'tipo' => ['nullable', 'in:riesgo_alto,aumento'],
        ]);
        $estado = $filtros['estado'] ?? 'nuevas';

        $base = $this->alcance($request);

        $conteos = [
            'nuevas' => (clone $base)->whereNull('vista_en')->count(),
            'vistas' => (clone $base)->whereNotNull('vista_en')->count(),
            'todas' => (clone $base)->count(),
        ];

        $alertas = (clone $base)
            ->with(['prediccion.alumno.carrera', 'prediccion.corte.periodo', 'prediccionAnterior', 'tutor'])

            ->when($estado === 'nuevas', fn ($q) => $q->whereNull('vista_en'))
            ->when($estado === 'vistas', fn ($q) => $q->whereNotNull('vista_en'))
            ->when($filtros['tipo'] ?? null, fn ($q, $t) => $q->where('tipo', $t))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $misNuevas = $request->user()->alertas()->whereNull('vista_en')->count();

        return view('alertas.index', compact('alertas', 'conteos', 'estado', 'filtros', 'misNuevas'));
    }

    /** Abre la ficha del alumno; si la alerta es del tutor, queda marcada como vista. */
    public function abrir(Request $request, Alerta $alerta): RedirectResponse
    {
        Gate::authorize('view', $alerta);

        if ($request->user()->can('update', $alerta) && ! $alerta->vista_en) {
            $alerta->update(['vista_en' => now()]);
        }

        return redirect()->route('alumnos.show', [$alerta->prediccion->alumno_id, 'tab' => 'porque']);
    }

    public function marcarVista(Alerta $alerta): RedirectResponse
    {
        Gate::authorize('update', $alerta);
        $alerta->update(['vista_en' => $alerta->vista_en ?? now()]);

        return back()->with('ok', 'Alerta marcada como vista.');
    }


    public function marcarTodas(Request $request): RedirectResponse
    {
        $total = $request->user()->alertas()->whereNull('vista_en')->update(['vista_en' => now()]);

        return back()->with('ok', $total === 1 ? '1 alerta marcada como vista.' : "{$total} alertas marcadas como vistas.");
    }

    /** R13: el tutor ve las suyas, el coordinador las de su carrera y el administrador todas. */
    private function alcance(Request $request): Builder
    {
        $user = $request->user();

        return Alerta::query()
            ->when($user->rol === 'tutor', fn ($q) => $q->where('tutor_id', $user->id))
            ->when($user->rol === 'coordinador', fn ($q) => $q->whereHas(
                'prediccion.alumno', fn ($a) => $a->where('carrera_id', $user->carrera_id)
            ));
    }
}
