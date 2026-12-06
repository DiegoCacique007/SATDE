@extends('layouts.app')

@section('titulo', 'Panel de equidad')
@section('seccion', 'Coordinación')

@use('App\Http\Controllers\EquidadController')

@section('contenido')
    @php
        $nombresEntrenamiento = ['genero' => 'Género', 'edad_ingreso' => 'Edad de ingreso', 'estado_civil' => 'Estado civil', 'foraneo' => 'Foráneo'];
        $pct = fn ($v) => $v === null ? '—' : round($v * 100).' %';
    @endphp

    {{-- Filtros --}}
    <form method="GET" class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-end">
        <label class="flex flex-1 flex-col gap-1 text-xs text-slate-600">Corte
            <select name="corte" class="campo" onchange="this.form.submit()" @disabled($cortes->isEmpty())>
                @forelse ($cortes as $c)
                    <option value="{{ $c->id }}" @selected($corte?->id === $c->id)>{{ $c->etiqueta() }}{{ $c->es_actual ? ' (actual)' : '' }}</option>
                @empty
                    <option>Sin cortes calculados con el modelo activo</option>
                @endforelse
            </select>
        </label>
        @if (auth()->user()->rol === 'admin')
            <label class="flex flex-col gap-1 text-xs text-slate-600 sm:w-56">Carrera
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
            Todavía no hay predicciones del modelo activo. Calcula el riesgo de un corte en <b>Modelo de IA</b> para auditar su equidad.
        </section>
    @else
        {{-- Resumen --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                ['Alumnos evaluados', $resumen['evaluados'], $corte->nombre()],
                ['Con datos de equidad', $resumen['evaluados'] ? round($resumen['con_datos'] / $resumen['evaluados'] * 100).' %' : '—', $resumen['con_datos'].' alumnos'],
                ['Con desenlace conocido', $resumen['con_desenlace'], 'para medir el recall'],
                ['Variables por revisar', $resumen['revisar'], 'de '.$auditoria->count()],
            ] as [$titulo, $valor, $detalle])
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <span class="text-xs text-slate-600">{{ $titulo }}</span>
                    <span @class(['block font-display text-3xl font-semibold tabular-nums', 'text-amber-700' => $titulo === 'Variables por revisar' && $valor > 0])>{{ $valor }}</span>
                    <span class="text-xs text-slate-500">{{ $detalle }}</span>
                </div>
            @endforeach
        </div>

        <section class="rounded-xl bg-acento-50 p-4 text-sm leading-relaxed text-slate-700">
            <b>Cómo leer este panel.</b> Para cada grupo se compara qué proporción de alumnos marca el sistema en riesgo (medio o alto).
            Si un grupo recibe menos del {{ EquidadController::REGLA_80 * 100 }} % de las alertas que el grupo con más alertas, se marca para revisar
            (<i>regla de las cuatro quintas partes</i>). Una diferencia no siempre es injusta: puede reflejar diferencias reales en la situación
            de los alumnos. Por eso, cuando se conoce el desenlace (abandonó o no), también se compara el <b>recall</b>: qué proporción de quienes
            sí abandonaron detectó el sistema en cada grupo. La diferencia máxima aceptada es de {{ EquidadController::LIMITE_RECALL * 100 }} puntos.

        </section>

        {{-- Auditoría por variable --}}
        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            @foreach ($auditoria as $a)
                <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-semibold">{{ $a['nombre'] }}</h2>
                        @if ($a['comparables'] < 2)
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Datos insuficientes</span>
                        @else
                            <x-estado :activo="! $a['revisar']" si="Sin disparidad" no="Revisar"/>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="tabla w-full min-w-[480px] border-collapse">
                            <thead><tr><th>Grupo</th><th>Alumnos</th><th>En riesgo</th><th>Riesgo promedio</th><th>Recall</th></tr></thead>
                            <tbody>
                            @foreach ($a['grupos'] as $g)
                                <tr>
                                    <td @class(['font-semibold', 'text-slate-500' => $g['grupo'] === 'Sin dato'])>{{ $g['grupo'] }}</td>
                                    @if ($g['visible'])
                                        <td class="tabular-nums">{{ $g['n'] }}</td>
                                        <td>
                                            <div class="flex items-center gap-2">
                                                <div class="h-2 w-20 rounded-full bg-slate-100" aria-hidden="true">
                                                    <div class="h-2 rounded-full bg-orange-600" style="width: {{ round($g['tasa'] * 100) }}%"></div>
                                                </div>
                                                <span class="text-sm tabular-nums">{{ $pct($g['tasa']) }}</span>
                                            </div>
                                        </td>

                                        <td class="tabular-nums">{{ $pct($g['promedio']) }}</td>
                                        <td class="tabular-nums">{{ $pct($g['recall']) }}</td>
                                    @else
                                        <td colspan="4" class="text-xs text-slate-500">Menos de {{ EquidadController::MINIMO }} alumnos: no se muestra para proteger su privacidad.</td>
                                    @endif
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-lg bg-slate-50 p-3">
                            <dt class="text-xs text-slate-600">Razón entre tasas de alerta</dt>
                            <dd @class(['font-semibold tabular-nums', 'text-amber-700' => $a['razon'] !== null && $a['razon'] < EquidadController::REGLA_80])>
                                {{ $a['razon'] === null ? '—' : number_format($a['razon'], 2) }}
                                <span class="text-xs font-normal text-slate-500">mínimo {{ number_format(EquidadController::REGLA_80, 2) }}</span>
                            </dd>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3">
                            <dt class="text-xs text-slate-600">Diferencia de recall</dt>
                            <dd @class(['font-semibold tabular-nums', 'text-amber-700' => $a['brecha_recall'] !== null && $a['brecha_recall'] > EquidadController::LIMITE_RECALL])>
                                {{ $a['brecha_recall'] === null ? 'Sin desenlaces' : round($a['brecha_recall'] * 100, 1).' pts' }}
                                <span class="text-xs font-normal text-slate-500">máximo {{ EquidadController::LIMITE_RECALL * 100 }} pts</span>
                            </dd>
                        </div>
                    </dl>
                </section>
            @endforeach
        </div>
    @endif


    {{-- Auditoría del modelo al entrenarse --}}
    @if ($entrenamiento)
        <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <h2 class="font-display text-lg font-semibold">Auditoría del modelo al entrenarse</h2>
                <p class="text-sm text-slate-600">Recall por grupo en los datos de prueba del modelo {{ $modelo->version }}, con intervalo de confianza del 95 % (bootstrap).</p>
            </div>
            <div class="overflow-x-auto">
                <table class="tabla w-full min-w-[640px] border-collapse">
                    <thead><tr><th>Variable</th><th>Recall por grupo</th><th>Diferencia</th><th>IC 95 %</th><th>Resultado</th></tr></thead>
                    <tbody>
                    @foreach ($entrenamiento as $variable => $e)
                        <tr>
                            <td class="font-semibold">{{ $nombresEntrenamiento[$variable] ?? $variable }}</td>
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
            <p class="text-xs text-slate-500">Las variables protegidas nunca entran al modelo ni a la IA que redacta los planes; solo se usan aquí, en conjunto, para vigilar que el sistema trate de forma pareja a todos los grupos.</p>
        </section>
    @endif

@endsection
