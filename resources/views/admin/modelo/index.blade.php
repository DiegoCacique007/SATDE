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
        // La precisión (qué parte de las alertas son correctas) se obtiene del F1 y el recall
        $precision = function ($m) {
            $f1 = (float) $m?->f1;
            $r = (float) $m?->recall_abandono;
            return $f1 > 0 && $r > 0 && (2 * $r - $f1) > 0 ? $f1 * $r / (2 * $r - $f1) : null;
        };
        $deCada = fn ($v, $base = 10) => $v === null ? '—' : round($v * $base).' de cada '.$base;
        $equidad = $activo?->hiperparametros['equidad'] ?? [];
        $nombresEquidad = ['genero' => 'Género', 'edad_ingreso' => 'Edad', 'estado_civil' => 'Estado civil', 'foraneo' => 'Lugar de origen'];
        $estadoEjecucion = [
            'terminada' => ['Terminado', 'bg-green-100 text-green-800'],
            'fallida' => ['Falló', 'bg-red-100 text-red-800'],
            'procesando' => ['Calculando', 'bg-amber-100 text-amber-800'],
            'en_cola' => ['En espera', 'bg-slate-100 text-slate-700'],
        ];
    @endphp

    {{-- ¿Qué es esta pantalla? --}}
    <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm leading-relaxed text-slate-700">
        <h2 class="font-display text-lg font-semibold text-slate-900">¿Qué hace esta pantalla?</h2>
        <p class="mt-1">
            El <b>modelo de IA</b> es el programa que calcula la probabilidad de que cada alumno abandone sus estudios.
            Aquí ves qué tan bien funciona, si es justo con todos los grupos, y desde aquí lo pones a calcular cada vez que cargas un corte nuevo.
        </p>
    </section>

    {{-- ===================== Estado del servicio y modelo activo ===================== --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
        <section class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-display text-lg font-semibold">Servicio de IA</h2>
            @if ($servicio)
                <p class="flex items-center gap-2 text-sm">
                    <span class="h-2.5 w-2.5 rounded-full bg-green-500" aria-hidden="true"></span>
                    <span class="font-semibold text-green-800">Encendido y listo</span>
                </p>
                <p class="text-sm text-slate-600">Tiene cargada la versión <span class="font-mono text-slate-900">{{ $servicio['modelo'] }}</span>.</p>
                @if ($activo && $servicio['modelo'] !== $activo->version)
                    <p class="rounded-lg bg-amber-50 p-3 text-xs text-amber-900">
                        El servicio tiene una versión distinta a la que usa SATDE. Presiona «Registrar modelo del servicio» y después «Usar este modelo».
                    </p>
                @endif
            @else
                <p class="flex items-center gap-2 text-sm">
                    <span class="h-2.5 w-2.5 rounded-full bg-red-500" aria-hidden="true"></span>
                    <span class="font-semibold text-red-800">Apagado</span>
                </p>
                <p class="text-sm text-slate-600">Sin el servicio no se puede calcular el riesgo. Para encenderlo, abre una terminal y escribe:</p>
                <pre class="overflow-x-auto rounded-lg bg-slate-900 p-3 text-xs text-slate-100">cd ia
.venv\Scripts\Activate.ps1
python servicio.py</pre>
            @endif
        </section>

        <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-display text-lg font-semibold">¿Qué tan bien funciona el modelo?</h2>
                @if ($activo)
                    <span class="font-mono text-xs text-slate-500">Versión {{ $activo->version }}</span>
                @endif
            </div>
            @if ($activo && $activo->recall_abandono !== null)
                @php $p = $precision($activo); $umbral = $activo->hiperparametros['umbral'] ?? null; @endphp
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-xl bg-green-50 p-4">
                        <span class="block font-display text-2xl font-semibold text-green-900">{{ $deCada($activo->recall_abandono) }}</span>
                        <span class="text-sm text-green-900">alumnos que abandonan son detectados a tiempo.</span>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <span class="block font-display text-2xl font-semibold">{{ $p === null ? '—' : $deCada($p, 3) }}</span>
                        <span class="text-sm text-slate-700">alertas son correctas; las demás son falsas alarmas.</span>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <span class="block font-display text-2xl font-semibold">{{ $umbral !== null ? round($umbral * 100).' %' : '—' }}</span>
                        <span class="text-sm text-slate-700">de probabilidad o más y el alumno se marca en riesgo.</span>
                    </div>
                </div>
                <p class="text-sm text-slate-600">
                    En pocas palabras: el modelo prefiere <b>no dejar escapar a un alumno en riesgo</b>, aunque a veces dé una falsa alarma.
                    Una tutoría de más cuesta poco; perder a un alumno cuesta mucho.
                    Se entrenó con {{ $activo->registros_entrenamiento ? number_format($activo->registros_entrenamiento).' alumnos' : 'datos históricos' }}
                    el {{ $activo->entrenado_en?->translatedFormat('d M Y') }}.
                </p>
                <details class="text-xs text-slate-600">
                    <summary class="cursor-pointer font-medium text-acento-800">Detalle técnico</summary>
                    <p class="mt-2">
                        Algoritmo: {{ str_replace('_', ' ', $activo->algoritmo) }} ·
                        Recall {{ round($activo->recall_abandono * 100) }} % ·
                        Precisión {{ $p === null ? '—' : round($p * 100).' %' }} ·
                        F1 {{ round($activo->f1 * 100) }} % ·
                        AUC {{ round($activo->auc * 100) }} % (de cada 100 parejas de un alumno que abandona y uno que no, en {{ round($activo->auc * 100) }} le asigna más riesgo al que abandona).
                    </p>
                </details>
            @elseif ($activo)
                <p class="text-sm text-slate-600">La versión en uso ({{ $activo->version }}) es de demostración y no tiene medidas de desempeño. Registra y usa el modelo del servicio.</p>
            @else
                <p class="text-sm text-slate-600">Todavía no hay un modelo en uso. Con el servicio encendido, presiona «Registrar modelo del servicio» y luego «Usar este modelo».</p>
            @endif
        </section>
    </div>

    {{-- ===================== Calcular riesgo de un corte ===================== --}}
    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
        <div>
            <h2 class="font-display text-lg font-semibold">Calcular el riesgo de los alumnos</h2>
            <p class="text-sm text-slate-600">
                Hazlo cada vez que cargues las calificaciones de un corte. El sistema calcula el riesgo de cada alumno,
                explica por qué, propone escenarios y avisa a los tutores si alguien entra a riesgo alto.
                Al servicio solo se envía un código anónimo por alumno, nunca su nombre ni su matrícula.
            </p>
        </div>
        <form method="POST" action="{{ route('admin.modelo.ejecutar') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end"
              onsubmit="this.querySelector('button').disabled = true; this.querySelector('button span').textContent = 'Calculando… puede tardar un minuto'">
            @csrf
            <label class="flex flex-1 flex-col gap-1 text-xs text-slate-600">¿Qué corte quieres calcular?
                <select name="corte_id" class="campo" required>
                    @forelse ($cortes as $corte)
                        @php $hechos = $calculados[$corte->id] ?? 0; @endphp
                        <option value="{{ $corte->id }}" @selected($corte->es_actual)>
                            {{ $corte->etiqueta() }}{{ $corte->es_actual ? ' (actual)' : '' }} · {{ $corte->registros_count }} alumnos{{ $hechos ? " · {$hechos} ya calculados" : '' }}
                        </option>
                    @empty
                        <option value="">Primero carga los datos de un corte</option>
                    @endforelse
                </select>
            </label>
            <button type="submit" class="btn-primario" @disabled(! $servicio || ! $activo || $cortes->isEmpty())><span>Calcular riesgo</span></button>
        </form>
        @if (! $servicio || ! $activo)
            <p class="text-xs text-slate-500">Para calcular necesitas el servicio encendido y un modelo en uso.</p>
        @else
            <p class="text-xs text-slate-500">Si un alumno ya tiene su riesgo calculado en ese corte, se respeta y no se vuelve a calcular.</p>
        @endif
    </section>

    {{-- ===================== Equidad ===================== --}}
    @if ($equidad)
        <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <h2 class="font-display text-lg font-semibold">¿Detecta igual a todos los grupos?</h2>
                <p class="text-sm text-slate-600">
                    Al entrenarlo se midió a cuántos alumnos que abandonaron detectaba en cada grupo.
                    Lo aceptable es que la diferencia no pase de 10 puntos. Para revisarlo con tus alumnos actuales, abre el <a href="{{ route('equidad.index') }}" class="font-medium text-acento-800 hover:underline">Panel de equidad</a>.
                </p>
            </div>
            <div class="flex flex-col divide-y divide-slate-100">
                @foreach ($equidad as $variable => $e)
                    <div class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-col gap-1">
                            <span class="font-semibold">{{ $nombresEquidad[$variable] ?? $variable }}</span>
                            <span class="text-sm text-slate-600">
                                Detecta a {{ collect($e['grupos'])->map(fn ($g, $grupo) => round($g['recall'] * 100).' % de '.$grupo)->implode(', ') }}.
                            </span>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-sm tabular-nums text-slate-700">{{ round($e['diferencia_recall'] * 100) }} puntos de diferencia</span>
                            <span @class(['rounded-full px-2.5 py-0.5 text-xs font-semibold',
                                          'bg-green-100 text-green-800' => $e['cumple'],
                                          'bg-amber-100 text-amber-800' => ! $e['cumple']])>{{ $e['cumple'] ? 'Parejo' : 'A revisar' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===================== Modelos registrados ===================== --}}
    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
        <div>
            <h2 class="font-display text-lg font-semibold">Versiones del modelo</h2>
            <p class="text-sm text-slate-600">Cada vez que se reentrena el modelo se crea una versión nueva. Solo una está en uso a la vez.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="tabla w-full min-w-[640px] border-collapse">
                <thead><tr><th>Versión</th><th>Detecta</th><th>Alertas correctas</th><th>Veces usada</th><th>Estado</th><th><span class="sr-only">Acción</span></th></tr></thead>
                <tbody>
                @forelse ($modelos as $modelo)
                    @php $pm = $precision($modelo); @endphp
                    <tr>
                        <td>
                            <span class="font-mono">{{ $modelo->version }}</span>
                            <span class="block text-xs text-slate-500">{{ str_replace('_', ' ', $modelo->algoritmo) }}</span>
                        </td>
                        <td>{{ $modelo->recall_abandono !== null ? $deCada($modelo->recall_abandono).' que abandonan' : '—' }}</td>
                        <td>{{ $pm !== null ? $deCada($pm, 3) : '—' }}</td>
                        <td class="tabular-nums">{{ $modelo->ejecuciones_count }}</td>
                        <td><x-estado :activo="$modelo->activo" si="En uso" no="Sin usar"/></td>
                        <td class="text-right">
                            @unless ($modelo->activo)
                                <form method="POST" action="{{ route('admin.modelo.activar', $modelo) }}"
                                      data-confirmar="¿Usar la versión {{ $modelo->version }}? Las listas de riesgo mostrarán sus resultados.">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-chico">Usar este modelo</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-slate-600">Aún no hay versiones registradas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- ===================== Historial de cálculos ===================== --}}
    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="font-display text-lg font-semibold">Historial de cálculos</h2>
        <div class="overflow-x-auto">
            <table class="tabla w-full min-w-[640px] border-collapse">
                <thead><tr><th>Fecha</th><th>Corte</th><th>Resultado</th><th>Alumnos</th><th>Comentarios</th></tr></thead>
                <tbody>
                @forelse ($ejecuciones as $ejecucion)
                    @php [$texto, $color] = $estadoEjecucion[$ejecucion->estado] ?? [ucfirst($ejecucion->estado), 'bg-slate-100 text-slate-700']; @endphp
                    <tr class="align-top">
                        <td class="whitespace-nowrap">{{ $ejecucion->created_at->translatedFormat('d M Y, H:i') }}</td>
                        <td>
                            {{ $ejecucion->corte->etiqueta() }}
                            <span class="block font-mono text-xs text-slate-500">{{ $ejecucion->modelo->version }}</span>
                        </td>
                        <td><span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $color }}">{{ $texto }}</span></td>
                        <td class="tabular-nums">{{ $ejecucion->alumnos_procesados }}</td>
                        <td class="max-w-md text-xs text-slate-600">{{ $ejecucion->mensaje_error ?? 'Sin observaciones' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-slate-600">Todavía no se ha calculado el riesgo de ningún corte.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
