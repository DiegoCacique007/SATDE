<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Corte;
use App\Models\EjecucionModelo;
use App\Models\ModeloIa;
use App\Models\Prediccion;
use App\Services\ServicioIa;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Modelo de IA en una sola vista: estado del servicio, modelos, equidad y ejecución por corte. */
class ModeloIaController extends Controller
{
    public function __construct(private ServicioIa $ia)
    {
    }

    public function index(): View
    {
        $servicio = $this->ia->salud();
        $activo = ModeloIa::activo();
        $modelos = ModeloIa::withCount('ejecuciones')->latest('entrenado_en')->get();

        $cortes = Corte::with('periodo')
            ->withCount('registros')
            ->has('registros')

            ->get()
            ->sortByDesc(fn ($c) => $c->periodo->fecha_inicio?->format('Ymd').sprintf('%02d', $c->numero))
            ->values();
        $calculados = $activo
            ? Prediccion::where('modelo_ia_id', $activo->id)->selectRaw('corte_id, count(*) as total')->groupBy('corte_id')->pluck('total', 'corte_id')
            : collect();

        $ejecuciones = EjecucionModelo::with(['corte.periodo', 'modelo'])->latest()->limit(10)->get();

        return view('admin.modelo.index', compact('servicio', 'activo', 'modelos', 'cortes', 'calculados', 'ejecuciones'));
    }

    public function registrar(): RedirectResponse
    {
        try {
            $modelo = $this->ia->registrarModelo();
        } catch (ConnectionException) {
            return back()->with('error', 'No se pudo conectar con el servicio de IA. ¿Está corriendo python servicio.py?');
        } catch (RequestException $e) {
            return back()->with('error', 'El servicio de IA respondió con un error: '.$e->response->json('error', $e->getMessage()));
        }

        return back()->with('ok', "Modelo {$modelo->version} registrado. Actívalo para usarlo en los cálculos.");
    }

    public function activar(ModeloIa $modelo): RedirectResponse
    {
        $this->ia->activar($modelo);

        return back()->with('ok', "Modelo {$modelo->version} activo. El umbral de riesgo medio quedó en "
            .round(($modelo->hiperparametros['umbral'] ?? 0.4) * 100).' %.');
    }


    public function ejecutar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['corte_id' => ['required', 'integer', 'exists:cortes,id']]);
        $activo = ModeloIa::activo();
        $servicio = $this->ia->salud();

        if (! $activo) {
            return back()->with('error', 'Primero registra y activa un modelo.');
        }
        if (! $servicio) {
            return back()->with('error', 'El servicio de IA no responde. Arráncalo con python servicio.py.');
        }
        if (($servicio['modelo'] ?? null) !== $activo->version) {
            return back()->with('error', "El servicio tiene cargado el modelo {$servicio['modelo']}, pero el activo es {$activo->version}. Registra y activa el del servicio.");
        }

        set_time_limit(0);
        $ejecucion = $this->ia->ejecutar(Corte::with('periodo')->findOrFail($datos['corte_id']), $activo, $request->user());

        return $ejecucion->estado === 'terminada'
            ? back()->with('ok', "Riesgo calculado para {$ejecucion->alumnos_procesados} alumnos.".($ejecucion->mensaje_error ? ' '.$ejecucion->mensaje_error : ''))
            : back()->with('error', 'La ejecución falló: '.$ejecucion->mensaje_error);
    }
}
