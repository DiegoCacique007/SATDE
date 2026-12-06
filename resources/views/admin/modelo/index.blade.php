@extends('layouts.app')

@section('titulo', 'Modelo de IA')
@section('seccion', 'Administración')

@section('acciones')
    <form method="POST" action="{{ route('admin.modelo.registrar') }}">
        @csrf
        <button type="submit" class="btn-secundario" @disabled(! $servicio)>Registrar modelo del servicio</button>
    </form>
@endsection

@section('contenido')
    @php
        $equidad = $activo?->hiperparametros['equidad'] ?? [];
        $nombresEquidad = ['genero' => 'Género', 'edad_ingreso' => 'Edad de ingreso', 'estado_civil' => 'Estado civil', 'foraneo' => 'Foráneo'];
        $colorEstado = ['terminada' => 'bg-green-100 text-green-800', 'fallida' => 'bg-red-100 text-red-800',
                        'procesando' => 'bg-amber-100 text-amber-800', 'en_cola' => 'bg-slate-100 text-slate-700'];
    @endphp

    {{-- ===================== Estado del servicio y modelo activo ===================== --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <section class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-display text-lg font-semibold">Servicio de IA</h2>
            @if ($servicio)
                <p class="flex items-center gap-2 text-sm">
                    <span class="h-2.5 w-2.5 rounded-full bg-green-500" aria-hidden="true"></span>
                    <span class="font-semibold text-green-800">Conectado</span>
                </p>
                <p class="text-sm text-slate-600">Modelo cargado: <span class="font-mono text-slate-900">{{ $servicio['modelo'] }}</span></p>
                @if ($activo && $servicio['modelo'] !== $activo->version)
                    <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-900">

                        El servicio tiene otro modelo que el activo en SATDE. Regístralo y actívalo antes de calcular.
                    </p>
                @endif
            @else
                <p class="flex items-center gap-2 text-sm">
                    <span class="h-2.5 w-2.5 rounded-full bg-red-500" aria-hidden="true"></span>
                    <span class="font-semibold text-red-800">Sin conexión</span>
                </p>
                <p class="text-sm text-slate-600">Arráncalo en una terminal:</p>
                <pre class="overflow-x-auto rounded-lg bg-slate-900 p-3 text-xs text-slate-100">cd ia
.venv\Scripts\Activate.ps1
python servicio.py</pre>
            @endif
        </section>

        <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-display text-lg font-semibold">Modelo activo</h2>
                @if ($activo)
                    <span class="font-mono text-sm text-slate-600">{{ $activo->version }} · {{ str_replace('_', ' ', $activo->algoritmo) }}</span>
                @endif
            </div>
            @if ($activo)
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ([
                        ['Recall', $activo->recall_abandono, 'desertores detectados'],
                        ['F1', $activo->f1, 'equilibrio general'],
                        ['AUC', $activo->auc, 'capacidad de distinguir'],
                        ['Umbral', $activo->hiperparametros['umbral'] ?? null, 'desde aquí hay riesgo'],
                    ] as [$nombre, $valor, $ayuda])
                        <div class="rounded-xl bg-slate-50 p-3">
                            <span class="text-xs text-slate-600">{{ $nombre }}</span>

                            <span class="block font-display text-2xl font-semibold tabular-nums">{{ $valor !== null ? number_format((float) $valor * 100, 0).' %' : '—' }}</span>
                            <span class="text-xs text-slate-500">{{ $ayuda }}</span>
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500">
                    Entrenado el {{ $activo->entrenado_en?->translatedFormat('d M Y, H:i') }}
                    @if ($activo->registros_entrenamiento) con {{ number_format($activo->registros_entrenamiento) }} alumnos @endif
                </p>
            @else
                <p class="text-sm text-slate-600">No hay modelo activo. Con el servicio conectado, usa «Registrar modelo del servicio» y luego actívalo.</p>
            @endif
        </section>
    </div>

    {{-- ===================== Calcular riesgo de un corte ===================== --}}
    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
        <div>
            <h2 class="font-display text-lg font-semibold">Calcular riesgo de un corte</h2>
            <p class="text-sm text-slate-600">Envía al servicio los registros del corte (solo con el código anónimo de cada alumno) y guarda riesgo, factores, escenarios y alertas. Los alumnos que ya tienen predicción con este modelo se omiten.</p>
        </div>
        <form method="POST" action="{{ route('admin.modelo.ejecutar') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end"
              onsubmit="this.querySelector('button').disabled = true; this.querySelector('button span').textContent = 'Calculando…'">
            @csrf
            <label class="flex flex-1 flex-col gap-1 text-xs text-slate-600">Corte
                <select name="corte_id" class="campo" required>
                    @forelse ($cortes as $corte)
                        @php $hechos = $calculados[$corte->id] ?? 0; @endphp
                        <option value="{{ $corte->id }}" @selected($corte->es_actual)>
                            {{ $corte->etiqueta() }} · {{ $corte->registros_count }} registros{{ $hechos ? " · {$hechos} ya calculados" : '' }}{{ $corte->es_actual ? ' (actual)' : '' }}
                        </option>
                    @empty

                        <option value="">No hay cortes con registros cargados</option>
                    @endforelse
                </select>
            </label>
            <button type="submit" class="btn-primario" @disabled(! $servicio || ! $activo || $cortes->isEmpty())><span>Calcular riesgo</span></button>
        </form>
        @if (! $servicio || ! $activo)
            <p class="text-xs text-slate-500">Para calcular se necesita el servicio conectado y un modelo activo.</p>
        @endif
    </section>

    {{-- ===================== Equidad ===================== --}}
    @if ($equidad)
        <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <h2 class="font-display text-lg font-semibold">Auditoría de equidad del modelo activo</h2>
                <p class="text-sm text-slate-600">Diferencia de recall entre grupos (cuántos desertores detecta en cada uno). El criterio del proyecto es no pasar de 10 puntos.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="tabla w-full min-w-[640px] border-collapse">
                    <thead><tr><th>Variable</th><th>Recall por grupo</th><th>Diferencia</th><th>IC 95 %</th><th>Resultado</th></tr></thead>
                    <tbody>
                    @foreach ($equidad as $variable => $e)
                        <tr>
                            <td class="font-semibold">{{ $nombresEquidad[$variable] ?? $variable }}</td>
                            <td>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($e['grupos'] as $grupo => $g)
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs tabular-nums">{{ $grupo }}: {{ round($g['recall'] * 100) }} %</span>
                                    @endforeach
                                </div>
                            </td>

                            <td class="tabular-nums">{{ round($e['diferencia_recall'] * 100, 1) }} pts</td>
                            <td class="tabular-nums text-slate-600">{{ isset($e['ic95']) ? round($e['ic95'][0] * 100, 1).' – '.round($e['ic95'][1] * 100, 1) : '—' }}</td>
                            <td><x-estado :activo="$e['cumple']" si="Cumple" no="Revisar"/></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- ===================== Modelos registrados ===================== --}}
    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="font-display text-lg font-semibold">Modelos registrados</h2>
        <div class="overflow-x-auto">
            <table class="tabla w-full min-w-[640px] border-collapse">
                <thead><tr><th>Versión</th><th>Algoritmo</th><th>Recall</th><th>F1</th><th>AUC</th><th>Ejecuciones</th><th>Estado</th><th><span class="sr-only">Acción</span></th></tr></thead>
                <tbody>
                @forelse ($modelos as $modelo)
                    <tr>
                        <td class="font-mono">{{ $modelo->version }}</td>
                        <td>{{ str_replace('_', ' ', $modelo->algoritmo) }}</td>
                        <td class="tabular-nums">{{ $modelo->recall_abandono !== null ? round($modelo->recall_abandono * 100).' %' : '—' }}</td>
                        <td class="tabular-nums">{{ $modelo->f1 !== null ? round($modelo->f1 * 100).' %' : '—' }}</td>
                        <td class="tabular-nums">{{ $modelo->auc !== null ? round($modelo->auc * 100).' %' : '—' }}</td>
                        <td class="tabular-nums">{{ $modelo->ejecuciones_count }}</td>
                        <td><x-estado :activo="$modelo->activo" si="Activo" no="Inactivo"/></td>
                        <td class="text-right">
                            @unless ($modelo->activo)
                                <form method="POST" action="{{ route('admin.modelo.activar', $modelo) }}"
                                      data-confirmar="¿Activar el modelo {{ $modelo->version }}? Las listas de riesgo usarán sus predicciones.">
                                    @csrf

                                    @method('PATCH')
                                    <button type="submit" class="btn-chico">Activar</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-8 text-center text-slate-600">Aún no hay modelos registrados.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- ===================== Últimas ejecuciones ===================== --}}
    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="font-display text-lg font-semibold">Últimas ejecuciones</h2>
        <div class="overflow-x-auto">
            <table class="tabla w-full min-w-[640px] border-collapse">
                <thead><tr><th>Fecha</th><th>Corte</th><th>Modelo</th><th>Estado</th><th>Alumnos</th><th>Observaciones</th></tr></thead>
                <tbody>
                @forelse ($ejecuciones as $ejecucion)
                    <tr class="align-top">
                        <td class="whitespace-nowrap">{{ $ejecucion->created_at->translatedFormat('d M Y, H:i') }}</td>
                        <td>{{ $ejecucion->corte->etiqueta() }}</td>
                        <td class="font-mono text-xs">{{ $ejecucion->modelo->version }}</td>
                        <td><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $colorEstado[$ejecucion->estado] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $ejecucion->estado)) }}</span></td>
                        <td class="tabular-nums">{{ $ejecucion->alumnos_procesados }}</td>
                        <td class="max-w-md text-xs text-slate-600">{{ $ejecucion->mensaje_error ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-slate-600">Todavía no se ha ejecutado ningún modelo.</td></tr>

                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
