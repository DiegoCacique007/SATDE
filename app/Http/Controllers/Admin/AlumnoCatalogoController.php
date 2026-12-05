<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AlumnoRequest;
use App\Models\Alumno;
use App\Models\BitacoraAcceso;
use App\Models\Carrera;
use App\Models\Corte;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Catálogo de alumnos (datos escolares, tutor y datos protegidos) en una sola vista. */
class AlumnoCatalogoController extends Controller
{
    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'carrera_id' => ['nullable', 'integer'],
            'semestre' => ['nullable', 'integer', 'between:1,12'],
            'sin_tutor' => ['nullable', 'boolean'],
        ]);

        $alumnos = Alumno::query()
            ->with(['carrera', 'datosSensibles', 'asignacionVigente.tutor'])
            ->when($filtros['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('nombre', 'like', "%{$t}%")->orWhere('matricula', 'like', "%{$t}%")))
            ->when($filtros['carrera_id'] ?? null, fn ($q, $c) => $q->where('carrera_id', $c))
            ->when($filtros['semestre'] ?? null, fn ($q, $s) => $q->where('semestre', $s))
            ->when($request->boolean('sin_tutor'), fn ($q) => $q->doesntHave('asignacionVigente'))
            ->orderBy('nombre')
            ->paginate(20)
            ->withQueryString();

        $carreras = Carrera::where('activa', true)->orderBy('clave')->get();
        $tutores = User::where('rol', 'tutor')->where('activo', true)->with('carrera')->orderBy('name')->get();

        return view('admin.alumnos.index', compact('alumnos', 'carreras', 'tutores', 'filtros'));
    }

    public function store(AlumnoRequest $request): RedirectResponse
    {
        $corte = Corte::actual();
        if ($request->filled('tutor_id') && ! $corte) {
            return back()->withInput()->with('error', 'Para asignar un tutor primero marca un corte como actual en Periodos y cortes.');
        }

        DB::transaction(function () use ($request, $corte) {
            $alumno = Alumno::create($request->datosAlumno());
            $alumno->datosSensibles()->create($request->datosSensibles());

            if ($request->filled('tutor_id')) {
                $alumno->asignaciones()->create([
                    'tutor_id' => $request->integer('tutor_id'),
                    'periodo_id' => $corte->periodo_id,
                    'fecha_inicio' => today(),
                ]);
            }

            BitacoraAcceso::registrar('crear_alumno', $alumno->id);
        });

        return back()->with('ok', 'Alumno registrado.');
    }

    public function update(AlumnoRequest $request, Alumno $alumno): RedirectResponse
    {
        $corte = Corte::actual();
        $nuevoTutor = $request->filled('tutor_id') ? $request->integer('tutor_id') : null;
        $vigente = $alumno->asignacionVigente;

        if ($nuevoTutor && $nuevoTutor !== $vigente?->tutor_id && ! $corte) {
            return back()->withInput()->with('error', 'Para asignar un tutor primero marca un corte como actual en Periodos y cortes.');
        }

        DB::transaction(function () use ($request, $alumno, $corte, $nuevoTutor, $vigente) {
            $alumno->update($request->datosAlumno());
            $alumno->datosSensibles()->updateOrCreate([], $request->datosSensibles());

            // R4: si cambia el tutor se cierra la asignación anterior y se abre otra (queda el historial)
            if ($nuevoTutor !== $vigente?->tutor_id) {
                $vigente?->update(['fecha_fin' => today()]);
                if ($nuevoTutor) {
                    $alumno->asignaciones()->create([
                        'tutor_id' => $nuevoTutor,
                        'periodo_id' => $corte->periodo_id,
                        'fecha_inicio' => today(),
                    ]);
                }
            }

            BitacoraAcceso::registrar('editar_alumno', $alumno->id);
        });

        return back()->with('ok', 'Alumno actualizado.');
    }

    public function destroy(Alumno $alumno): RedirectResponse
    {
        DB::transaction(function () use ($alumno) {
            $alumno->asignacionVigente?->update(['fecha_fin' => today()]);
            BitacoraAcceso::registrar('baja_alumno', $alumno->id);
            $alumno->delete(); // baja lógica: conserva predicciones e intervenciones
        });

        return back()->with('ok', 'Alumno dado de baja.');
    }
}
