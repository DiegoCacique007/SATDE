@extends('layouts.app')

@section('titulo', 'Panel de equidad')
@section('seccion', 'Coordinación')

@use('App\Http\Controllers\EquidadController')

@section('contenido')
    @php
        $nombresEntrenamiento = ['genero' => 'Género', 'edad_ingreso' => 'Edad', 'estado_civil' => 'Estado civil', 'foraneo' => 'Lugar de origen'];
        $veredictos = [
            'parejo' => ['Trato parejo', 'bg-green-100 text-green-800', 'border-green-200'],
            'revisar' => ['Diferencia a revisar', 'bg-amber-100 text-amber-800', 'border-amber-300'],
            'sin_datos' => ['Sin datos suficientes', 'bg-slate-100 text-slate-700', 'border-slate-200'],
        ];
    @endphp

    {{-- ¿Para qué sirve? --}}
    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
        <div>
            <h2 class="font-display text-lg font-semibold">¿El sistema trata igual a todos los alumnos?</h2>
            <p class="mt-1 text-sm text-slate-600">
                Esta pantalla revisa que el sistema no marque en riesgo a un grupo mucho más que a otro sin una razón.
                Solo muestra totales: nunca aparece un alumno con nombre, y los grupos de menos de {{ EquidadController::MINIMO }} alumnos se ocultan.
            </p>
        </div>
        <div class="grid grid-cols-1 gap-2 text-sm sm:grid-cols-3">
            <p class="flex items-start gap-2"><span class="mt-0.5 rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800">Trato parejo</span><span class="text-slate-600">Todos los grupos reciben alertas en proporciones parecidas.</span></p>
            <p class="flex items-start gap-2"><span class="mt-0.5 whitespace-nowrap rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">A revisar</span><span class="text-slate-600">Un grupo recibe muchas más alertas. No significa discriminación: revisa si tiene una explicación real.</span></p>
            <p class="flex items-start gap-2"><span class="mt-0.5 whitespace-nowrap rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">Sin datos</span><span class="text-slate-600">Hay muy pocos alumnos para comparar.</span></p>
        </div>
    </section>

    {{-- Filtros --}}
    <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end">
        <label class="flex flex-1 flex-col gap-1 text-xs text-slate-600">Corte que quieres revisar
            <select name="corte" class="campo" onchange="this.form.submit()" @disabled($cortes->isEmpty())>
                @forelse ($cortes as $c)
                    <option value="{{ $c->id }}" @selected($corte?->id === $c->id)>{{ $c->etiqueta() }}{{ $c->es_actual ? ' (actual)' : '' }}</option>
                @empty
                    <option>Sin cortes calculados con el modelo activo</option>
                @endforelse
            </select>
        </label>
        @if (auth()->user()->rol === 'admin')
            <label class="flex flex-col gap-1 text-xs text-slate-600 sm:w-64">Carrera
                <select name="carrera" class="campo" onchange="this.form.submit()">
                    <option value="">Todas las carreras</option>
                    @foreach ($carreras as $c)
                        <option value="{{ $c->id }}" @selected($carreraId === $c->id)>{{ $c->clave }} · {{ $c->nombre }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        <noscript><button type="submit" class="btn-secundario">Ver</button></noscript>
    </form>

    @if (! $modelo || ! $corte)
        <section class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-600">
            Todavía no hay resultados del modelo activo. Primero calcula el riesgo de un corte en <b>Modelo de IA</b>.
        </section>
    @else
        {{-- Resumen en una frase --}}
        <p @class([
            'rounded-xl border p-4 text-sm',
            'border-green-200 bg-green-50 text-green-900' => $resumen['revisar'] === 0,
            'border-amber-300 bg-amber-50 text-amber-900' => $resumen['revisar'] > 0,
        ])>
            Se revisaron <b>{{ $resumen['evaluados'] }} alumnos</b> en {{ $corte->etiqueta() }}.
            @if ($resumen['revisar'] === 0)
                No se encontraron diferencias importantes entre grupos.
            @else
                Hay <b>{{ $resumen['revisar'] }} {{ $resumen['revisar'] === 1 ? 'aspecto' : 'aspectos' }} con diferencias</b> que conviene revisar.
            @endif
            @if ($resumen['con_datos'] < $resumen['evaluados'])
                {{ $resumen['evaluados'] - $resumen['con_datos'] }} alumnos no tienen estos datos y aparecen como «Sin dato».
            @endif
        </p>

        {{-- Una tarjeta por aspecto --}}
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            @foreach ($auditoria as $a)
                @php [$etiqueta, $colorEtiqueta, $borde] = $veredictos[$a['veredicto']]; @endphp
                <section class="flex flex-col gap-4 rounded-xl border-2 bg-white p-5 {{ $borde }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-semibold">{{ $a['nombre'] }}</h2>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $colorEtiqueta }}">{{ $etiqueta }}</span>
                    </div>

                    <p class="text-sm leading-relaxed text-slate-800">{{ $a['mensaje'] }}</p>

                    {{-- Barras: qué parte de cada grupo está en riesgo --}}
                    <div class="flex flex-col gap-2.5">
                        @foreach ($a['grupos'] as $g)
                            @if ($g['visible'])
                                <div class="grid grid-cols-[110px_1fr_92px] items-center gap-3 text-sm">
                                    <span @class(['font-medium', 'text-slate-500' => $g['grupo'] === 'Sin dato'])>{{ $g['grupo'] }}</span>
                                    <div class="h-3 rounded-full bg-slate-100" aria-hidden="true">
                                        <div class="h-3 rounded-full bg-orange-600" style="width: {{ max(round($g['tasa'] * 100), $g['tasa'] > 0 ? 2 : 0) }}%"></div>
                                    </div>
                                    <span class="text-right tabular-nums text-slate-700">{{ round($g['tasa'] * $g['n']) }} de {{ $g['n'] }} · <b>{{ round($g['tasa'] * 100) }} %</b></span>
                                </div>
                            @else
                                <p class="text-xs text-slate-500"><span class="font-medium text-slate-600">{{ $g['grupo'] }}:</span> menos de {{ EquidadController::MINIMO }} alumnos, se oculta para proteger su privacidad.</p>
                            @endif
                        @endforeach
                        <p class="text-xs text-slate-500">La barra muestra qué parte de cada grupo marca el sistema en riesgo (medio o alto).</p>
                    </div>

                    @if ($a['muestra_chica'])
                        <p class="rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                            <b>Ojo:</b> los grupos son pequeños; con tan pocos alumnos, uno solo puede cambiar mucho el resultado. Tómalo como una señal para observar, no como una conclusión.
                        </p>
                    @endif

                    <details class="text-xs text-slate-600">
                        <summary class="cursor-pointer font-medium text-acento-800">Detalle técnico</summary>
                        <dl class="mt-2 grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                            <div><dt class="inline">Razón entre tasas de alerta:</dt> <dd class="inline font-semibold tabular-nums">{{ $a['razon'] === null ? '—' : number_format($a['razon'], 2) }}</dd> (mínimo {{ number_format(EquidadController::REGLA_80, 2) }}, regla del 80 %)</div>
                            <div><dt class="inline">Diferencia de recall:</dt> <dd class="inline font-semibold tabular-nums">{{ $a['brecha_recall'] === null ? 'sin desenlaces todavía' : round($a['brecha_recall'] * 100, 1).' pts' }}</dd> (máximo {{ EquidadController::LIMITE_RECALL * 100 }} pts)</div>
                            @foreach ($a['grupos']->where('visible', true) as $g)
                                <div>{{ $g['grupo'] }}: riesgo promedio {{ round($g['promedio'] * 100) }} %@if ($g['recall'] !== null), detectó al {{ round($g['recall'] * 100) }} % de quienes abandonaron @endif</div>
                            @endforeach
                        </dl>
                    </details>
                </section>
            @endforeach
        </div>
    @endif

    {{-- Auditoría del modelo al entrenarse --}}
    @if ($entrenamiento)
        <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <h2 class="font-display text-lg font-semibold">Cuando se entrenó el modelo, ¿detectaba igual a todos?</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Se probó el modelo con alumnos que ya habían abandonado y se midió a cuántos detectaba en cada grupo.
                    Lo aceptable es que la diferencia entre grupos no pase de {{ EquidadController::LIMITE_RECALL * 100 }} puntos.
                </p>
            </div>
            <div class="flex flex-col divide-y divide-slate-100">
                @foreach ($entrenamiento as $variable => $e)
                    <div class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-col gap-1">
                            <span class="font-semibold">{{ $nombresEntrenamiento[$variable] ?? $variable }}</span>
                            <span class="text-sm text-slate-600">
                                Detectaba a
                                {{ collect($e['grupos'])->map(fn ($g, $grupo) => round($g['recall'] * 100).' % de '.$grupo)->implode(', ') }}.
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
            <p class="text-xs text-slate-500">
                Las variables de esta pantalla (género, edad, lugar de origen, escolaridad de los padres) nunca se usan para calcular el riesgo
                ni para redactar los planes; solo sirven para vigilar que el sistema sea justo.
            </p>
        </section>
    @endif
@endsection
