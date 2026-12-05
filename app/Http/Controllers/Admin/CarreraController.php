<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CarreraRequest;
use App\Models\Carrera;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Catálogo de carreras: lista, alta, edición y baja en una sola vista. */
class CarreraController extends Controller
{
    public function index(): View
    {
        $carreras = Carrera::withCount(['alumnos', 'usuarios'])->orderBy('clave')->get();

        return view('admin.carreras.index', compact('carreras'));
    }

    public function store(CarreraRequest $request): RedirectResponse
    {
        Carrera::create([...$request->validated(), 'activa' => $request->boolean('activa')]);

        return back()->with('ok', 'Carrera registrada.');
    }

    public function update(CarreraRequest $request, Carrera $carrera): RedirectResponse
    {
        $carrera->update([...$request->validated(), 'activa' => $request->boolean('activa')]);

        return back()->with('ok', 'Carrera actualizada.');
    }

    public function destroy(Carrera $carrera): RedirectResponse
    {
        if ($carrera->alumnos()->withTrashed()->exists() || $carrera->usuarios()->withTrashed()->exists()) {
            return back()->with('error', "La carrera {$carrera->clave} tiene alumnos o usuarios: desactívala en lugar de eliminarla.");
        }

        $carrera->delete();

        return back()->with('ok', 'Carrera eliminada.');
    }
}
