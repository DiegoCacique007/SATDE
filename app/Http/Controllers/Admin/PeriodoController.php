<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PeriodoRequest;
use App\Models\Periodo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Periodos y sus cortes en una sola vista. */
class PeriodoController extends Controller
{
    public function index(): View
    {
        $periodos = Periodo::with(['cortes' => fn ($q) => $q->withCount(['registros', 'predicciones'])])
            ->orderByDesc('fecha_inicio')
            ->get();

        return view('admin.periodos.index', compact('periodos'));
    }

    public function store(PeriodoRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $periodo = Periodo::create($request->validated());
            // Todo periodo arranca con su corte de inscripción
            $periodo->cortes()->create(['numero' => 0, 'fecha_corte' => $periodo->fecha_inicio]);
        });

        return back()->with('ok', 'Periodo registrado con su corte de inscripción.');
    }

    public function update(PeriodoRequest $request, Periodo $periodo): RedirectResponse
    {
        $periodo->update($request->validated());

        return back()->with('ok', 'Periodo actualizado.');
    }

    public function destroy(Periodo $periodo): RedirectResponse
    {
        $conDatos = $periodo->cortes()->where(fn ($q) => $q->has('registros')->orHas('predicciones'))->exists();
        if ($conDatos) {
            return back()->with('error', "El periodo {$periodo->nombre} ya tiene datos académicos y no se puede eliminar.");
        }

        DB::transaction(function () use ($periodo) {
            $periodo->cortes()->delete();
            $periodo->delete();
        });

        return back()->with('ok', 'Periodo eliminado.');
    }
}
