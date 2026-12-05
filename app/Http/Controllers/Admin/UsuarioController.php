<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UsuarioRequest;
use App\Models\Carrera;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Usuarios y roles en una sola vista. */
class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'rol' => ['nullable', 'in:tutor,coordinador,admin'],
        ]);

        $usuarios = User::query()
            ->with('carrera')
            ->withCount(['asignaciones as tutorados_count' => fn ($q) => $q->whereNull('fecha_fin')])
            ->when($filtros['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")))
            ->when($filtros['rol'] ?? null, fn ($q, $r) => $q->where('rol', $r))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $carreras = Carrera::where('activa', true)->orderBy('clave')->get();

        return view('admin.usuarios.index', compact('usuarios', 'carreras', 'filtros'));
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        User::create([...$request->validated(), 'activo' => $request->boolean('activo')]);

        return back()->with('ok', 'Usuario creado.');
    }

    public function update(UsuarioRequest $request, User $usuario): RedirectResponse
    {
        $datos = [...$request->validated(), 'activo' => $request->boolean('activo')];

        if (blank($datos['password'] ?? null)) {
            unset($datos['password']); // vacío = no cambiar la contraseña
        }

        if ($usuario->is($request->user()) && ($datos['rol'] !== 'admin' || ! $datos['activo'])) {
            return back()->with('error', 'No puedes quitarte el rol de administrador ni desactivar tu propia cuenta.');
        }

        $usuario->update($datos);

        return back()->with('ok', 'Usuario actualizado.');
    }

    public function destroy(Request $request, User $usuario): RedirectResponse
    {
        if ($usuario->is($request->user())) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        if ($usuario->asignaciones()->whereNull('fecha_fin')->exists()) {
            return back()->with('error', "{$usuario->name} todavía tiene alumnos asignados: reasígnalos antes de eliminar la cuenta.");
        }

        $usuario->delete(); // baja lógica: conserva su historial

        return back()->with('ok', 'Usuario dado de baja.');
    }
}
