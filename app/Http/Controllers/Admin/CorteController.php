<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CorteRequest;
use App\Models\Corte;
use App\Models\Periodo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/** Los cortes se administran dentro de la vista de periodos. */
class CorteController extends Controller
{
    public function store(CorteRequest $request, Periodo $periodo): RedirectResponse
    {
        $periodo->cortes()->create($request->validated());

        return back()->with('ok', 'Corte agregado.');
    }

    public function update(CorteRequest $request, Corte $corte): RedirectResponse
    {
        $corte->update($request->validated());

        return back()->with('ok', 'Corte actualizado.');
    }

    public function destroy(Corte $corte): RedirectResponse
    {
        if ($corte->es_actual || $corte->registros()->exists() || $corte->predicciones()->exists()) {
            return back()->with('error', 'No se puede eliminar un corte actual o que ya tiene datos.');
        }

        $corte->delete();

        return back()->with('ok', 'Corte eliminado.');
    }

    /** R3: solo un corte puede ser el actual. */
    public function actual(Corte $corte): RedirectResponse
    {
        DB::transaction(function () use ($corte) {
            Corte::where('es_actual', true)->update(['es_actual' => false]);
            $corte->update(['es_actual' => true]);
        });

        return back()->with('ok', "Ahora el corte actual es {$corte->nombre()} de {$corte->periodo->nombre}.");
    }
}
