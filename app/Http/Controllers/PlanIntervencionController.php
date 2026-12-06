<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\PlanIntervencion;
use App\Services\GeneradorPlan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/** Plan de intervención con IA: generar, editar, aceptar o descartar (todo desde la ficha del alumno). */
class PlanIntervencionController extends Controller
{
    public function store(Request $request, Alumno $alumno, GeneradorPlan $generador): RedirectResponse
    {
        Gate::authorize('view', $alumno);
        $prediccion = $alumno->prediccionActual;
        $volver = redirect()->route('alumnos.show', [$alumno, 'tab' => 'plan']);

        if (! $prediccion) {
            return $volver->with('error', 'El alumno no tiene una predicción de riesgo todavía.');
        }

        set_time_limit(300);
        try {
            $generador->generar($prediccion, $request->user());
        } catch (ConnectionException) {

            return $volver->with('error', 'No se pudo conectar con Ollama. Revisa que esté abierto (ollama serve) y que el modelo esté descargado.');
        } catch (RequestException $e) {
            return $volver->with('error', 'Ollama respondió con un error: '.$e->response->json('error', $e->getMessage()));
        } catch (RuntimeException $e) {
            return $volver->with('error', $e->getMessage());
        }

        return $volver->with('ok', 'Plan generado. Revísalo antes de aplicarlo.');
    }

    /** El tutor corrige el texto de las recomendaciones. */
    public function update(Request $request, PlanIntervencion $plan): RedirectResponse
    {
        Gate::authorize('view', $plan->prediccion->alumno);
        $datos = $request->validate([
            'recomendaciones' => ['required', 'array'],
            'recomendaciones.*.titulo' => ['required', 'string', 'max:150'],
            'recomendaciones.*.detalle' => ['required', 'string', 'max:2000'],
            'recomendaciones.*.plazo' => ['nullable', 'string', 'max:60'],
        ]);

        DB::transaction(function () use ($plan, $datos) {
            foreach ($plan->recomendaciones as $rec) {
                if ($nuevo = $datos['recomendaciones'][$rec->id] ?? null) {
                    $rec->update($nuevo);
                }
            }
            $plan->update(['estado' => 'editado', 'decidido_en' => now()]);
        });

        return redirect()->route('alumnos.show', [$plan->prediccion->alumno_id, 'tab' => 'plan'])
            ->with('ok', 'Plan editado y aceptado.');

    }

    /** Aceptar o descartar, con calificación opcional de cada recomendación (dato para el artículo). */
    public function decidir(Request $request, PlanIntervencion $plan): RedirectResponse
    {
        Gate::authorize('view', $plan->prediccion->alumno);
        $datos = $request->validate([
            'decision' => ['required', 'in:aceptado,descartado'],
            'notas_tutor' => ['nullable', 'string', 'max:2000'],
            'calificaciones' => ['nullable', 'array'],
            'calificaciones.*' => ['nullable', 'integer', 'between:1,5'],
        ]);

        DB::transaction(function () use ($plan, $datos) {
            foreach ($plan->recomendaciones as $rec) {
                $calificacion = $datos['calificaciones'][$rec->id] ?? null;
                $rec->update(['calificacion_tutor' => $calificacion ?: null]);
            }
            $plan->update([
                'estado' => $plan->estado === 'editado' && $datos['decision'] === 'aceptado' ? 'editado' : $datos['decision'],
                'notas_tutor' => $datos['notas_tutor'] ?? null,
                'decidido_en' => now(),
            ]);
        });

        return redirect()->route('alumnos.show', [$plan->prediccion->alumno_id, 'tab' => 'plan'])
            ->with('ok', $datos['decision'] === 'aceptado' ? 'Plan aceptado.' : 'Plan descartado. Puedes generar uno nuevo.');
    }
}
