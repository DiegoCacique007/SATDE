@extends('layouts.app')

@section('titulo', 'Ficha del alumno')
@section('seccion', 'Tutoría')

@section('contenido')
    @php
        $r = $alumno->registroActual;
        $pct = $prediccion?->porcentaje();
        $colorPct = match ($prediccion?->nivel) { 'alto' => 'text-red-800', 'medio' => 'text-amber-800', 'bajo' => 'text-green-800', default => 'text-slate-500' };
    @endphp

    <a href="{{ route('alumnos.index') }}" class="self-start text-sm text-acento-600 hover:underline">← Volver a la lista</a>

    {{-- Encabezado --}}
    <section class="flex flex-wrap items-center justify-between gap-6 rounded-xl border border-slate-200 bg-white p-5">
        <div class="flex items-center gap-4">
            <span class="flex h-14 w-14 items-center justify-center rounded-full bg-acento-100 font-display text-xl font-semibold text-acento-800">{{ $alumno->iniciales() }}</span>
            <div>
                <h2 class="font-display text-2xl font-semibold">{{ $alumno->nombre }}</h2>
                <p class="text-sm text-slate-600">{{ $alumno->matricula }} · {{ $alumno->carrera->clave }} · {{ $alumno->semestre }}° semestre · Tutor: {{ $alumno->asignacionVigente?->tutor?->name ?? 'Sin asignar' }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-5">
            <div class="flex flex-col items-end">
                <span class="text-xs text-slate-600">Probabilidad de abandono</span>
                <span class="font-display text-4xl font-semibold leading-tight {{ $colorPct }}">{{ $pct !== null ? $pct.' %' : '—' }}</span>
                <x-badge-riesgo :nivel="$prediccion?->nivel">
                    @if ($prediccion)
                        Riesgo {{ $prediccion->nivel }} @if ($cambio !== null) ·{{ $cambio > 0 ? '▲ +'.$cambio : ($cambio < 0 ? '▼ '.$cambio : 'sin cambio') }} pts @endif
                    @endif
                </x-badge-riesgo>
            </div>
            <a href="{{ route('intervenciones.create', ['alumno' => $alumno->id]) }}" class="flex min-h-11 items-center rounded-lg bg-acento-600 px-4 text-sm font-semibold text-white hover:bg-acento-800">Registrar intervención</a>
        </div>
    </section>

    {{-- Pestañas --}}
    <nav aria-label="Secciones de la ficha" class="flex flex-wrap gap-1 border-b border-slate-200">
        @foreach ($tabs as $clave => $nombre)
            <a href="{{ route('alumnos.show', [$alumno, 'tab' => $clave]) }}"
               @if ($tab === $clave) aria-current="page" @endif
               @class(['flex min-h-11 items-center border-b-[3px] px-4 text-sm',
                       'border-acento-600 font-semibold text-acento-800' => $tab === $clave,
                       'border-transparent font-medium text-slate-600 hover:text-slate-900' => $tab !== $clave])>{{ $nombre }}</a>
        @endforeach
    </nav>

    {{-- Resumen --}}
    @if ($tab === 'resumen')
        <div class="flex flex-wrap gap-4">
            <section class="flex flex-[1_1_420px] flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="font-display text-lg font-semibold">Datos académicos</h2>
                @if ($r)
                    <dl class="grid grid-cols-3 gap-4">
                        @foreach ([
                            'Promedio general' => $r->promedio_general,
                            'Materias reprobadas' => $r->materias_reprobadas,
                            'Asistencia' => $r->asistencia_pct !== null ? $r->asistencia_pct.' %' : '—',
                            'Adeudo de colegiatura' => $r->adeudo_colegiatura ? 'Sí · '.$r->meses_adeudo.' meses' : 'No',
                            'Beca' => $r->beca ? 'Sí' : 'No',
                            'Trabaja' => $r->trabaja_horas_semana ? $r->trabaja_horas_semana.' h/semana' : 'No',
                            'Puntaje de admisión' => $alumno->puntaje_admision ? $alumno->puntaje_admision.' / 100' : '—',
                            'Créditos aprobados' => $r->creditos_aprobados,
                            'Asesorías (h/semana)' => $r->asesorias_horas,
                        ] as $etiqueta => $valor)
                            <div>
                                <dt class="text-xs text-slate-600">{{ $etiqueta }}</dt>
                                <dd class="mt-1 text-lg font-semibold">{{ $valor }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @else
                    <p class="text-sm text-slate-600">No hay datos académicos cargados para este alumno.</p>
                @endif
            </section>

            <section class="flex flex-[1_1_320px] flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="font-display text-lg font-semibold">Evolución del riesgo</h2>
                @if ($alumno->predicciones->isEmpty())
                    <p class="text-sm text-slate-600">Sin predicciones todavía.</p>
                @else
                    <div class="flex h-44 items-end gap-6 border-b border-slate-300 px-3">
                        @foreach ($alumno->predicciones as $p)
                            @php $c = match ($p->nivel) { 'alto' => 'bg-orange-700', 'medio' => 'bg-amber-600', default => 'bg-green-600' }; @endphp
                            <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                                <span class="text-sm font-semibold">{{ $p->porcentaje() }} %</span>
                                <div class="w-full max-w-16 rounded-t-md {{ $c }}" style="height: {{ round($p->probabilidad * 140) }}px"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex gap-6 px-3">
                        @foreach ($alumno->predicciones as $p)
                            <span class="flex-1 text-center text-xs text-slate-600">{{ $p->corte->nombre() }}</span>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    @endif

    {{-- ¿Por qué está en riesgo? --}}
    @if ($tab === 'porque')
        <section class="flex flex-col gap-5 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <h2 class="font-display text-lg font-semibold">¿Por qué está en riesgo?</h2>
                <p class="mt-1 text-sm text-slate-600">Cada barra muestra cuántos puntos sube o baja la probabilidad respecto al promedio{{ $prediccion?->valor_base ? ' ('.round($prediccion->valor_base * 100).' %)' : '' }}. Calculado con SHAP{{ $prediccion?->modelo ? ' sobre el modelo '.$prediccion->modelo->algoritmo.' '.$prediccion->modelo->version : '' }}.</p>
            </div>
            @php $factores = $prediccion?->factores ?? collect(); @endphp
            @if ($factores->isEmpty())
                <p class="text-sm text-slate-600">Las explicaciones se generan al ejecutar el modelo de IA.</p>
            @else
                <div class="flex gap-4 text-sm text-slate-700">
                    <span class="flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded-sm bg-orange-700"></span>Aumenta el riesgo</span>
                    <span class="flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded-sm bg-blue-600"></span>Disminuye el riesgo</span>
                </div>
                @php $maxImpacto = max(0.01, $factores->max(fn ($f) => abs($f->impacto))); @endphp
                <div class="flex flex-col gap-2.5">
                    @foreach ($factores as $f)
                        @php $ancho = round(abs($f->impacto) / $maxImpacto * 100); @endphp
                        <div class="grid grid-cols-[240px_1fr_1fr_64px] items-center">
                            <span class="pr-3 text-sm">{{ $f->etiqueta }} <span class="text-slate-600">({{ $f->valor }})</span></span>
                            <div class="flex h-7 items-center justify-end border-r border-slate-400">
                                @unless ($f->aumentaRiesgo())<div class="h-5 rounded-l bg-blue-600" style="width: {{ $ancho }}%"></div>@endunless
                            </div>
                            <div class="flex h-7 items-center">
                                @if ($f->aumentaRiesgo())<div class="h-5 rounded-r bg-orange-700" style="width: {{ $ancho }}%"></div>@endif
                            </div>
                            <span @class(['text-right text-sm font-semibold', 'text-orange-800' => $f->aumentaRiesgo(), 'text-blue-700' => ! $f->aumentaRiesgo()])>{{ $f->impacto > 0 ? '+' : '−' }}{{ abs(round($f->impacto * 100)) }} pts</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    {{-- ¿Qué pasaría si…? --}}
    @if ($tab === 'escenarios')
        <section class="flex flex-col gap-4">
            <div>
                <h2 class="font-display text-lg font-semibold">Escenarios sugeridos</h2>
                <p class="mt-1 text-sm text-slate-600">Cambios mínimos y alcanzables que bajarían el riesgo. Nunca usan edad, género, estado civil ni lugar de origen.</p>
            </div>
            @if (! $prediccion || $prediccion->contrafactuales->isEmpty())
                <p class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">Los escenarios se generan con DiCE al ejecutar el modelo de IA. El simulador interactivo llega en un sprint posterior.</p>
            @else
                <div class="grid grid-cols-[repeat(auto-fit,minmax(260px,1fr))] gap-4">
                    @foreach ($prediccion->contrafactuales as $cf)
                        <article class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5">
                            <h3 class="font-display font-semibold">{{ $cf->titulo }}</h3>
                            <ul class="flex flex-col gap-1 text-sm text-slate-700">
                                @foreach ($cf->cambios as $c)
                                    <li>{{ $c->etiqueta() }}: {{ $c->valor_actual }} → <b>{{ $c->valor_propuesto }}</b></li>
                                @endforeach
                            </ul>
                            <p class="flex items-baseline gap-2 text-sm"><span class="text-slate-600">Riesgo:</span><span class="text-slate-600 line-through">{{ $pct }} %</span><span class="font-display text-2xl font-semibold text-green-800">{{ round($cf->probabilidad_resultante * 100) }} %</span></p>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    {{-- Plan de intervención --}}
    @if ($tab === 'plan')
        @php $plan = $prediccion?->planes->sortByDesc('id')->first(); @endphp
        @if ($plan)
            <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-display text-lg font-semibold">Plan de intervención</h2>
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ ucfirst($plan->estado) }} · {{ $plan->modelo_llm }}</span>
                </div>
                @foreach ($plan->recomendaciones as $rec)
                    <div class="flex gap-3.5 rounded-xl border border-slate-200 p-4">
                        <span class="flex h-8 w-8 flex-none items-center justify-center rounded-lg bg-acento-100 font-semibold text-acento-800">{{ $rec->orden }}</span>
                        <div class="flex flex-col gap-1.5">
                            <h3 class="font-display font-semibold">{{ $rec->titulo }}</h3>
                            <p class="text-sm leading-relaxed text-slate-700">{{ $rec->detalle }}</p>
                            <div class="flex flex-wrap gap-2 text-xs">
                                @if ($rec->plazo)<span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-slate-700">Plazo: {{ $rec->plazo }}</span>@endif
                                <span class="rounded-full bg-orange-100 px-2.5 py-0.5 text-orange-800">Fuente: {{ $rec->tipo_fuente === 'shap' ? 'factor SHAP' : 'escenario contrafactual' }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
                <p class="text-xs text-slate-600">Generado por IA a partir de los datos del sistema. Revísalo antes de aplicarlo.</p>
            </section>
        @else
            <section class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <h2 class="font-display text-lg font-semibold">Plan de intervención con IA</h2>
                <p class="max-w-xl text-sm text-slate-600">Aquí el modelo de lenguaje redactará recomendaciones a partir de los factores y escenarios de este alumno. Se programa en un sprint posterior.</p>
                <button type="button" disabled class="min-h-11 cursor-not-allowed rounded-lg bg-slate-300 px-4 text-sm font-semibold text-slate-600">Generar plan con IA</button>
            </section>
        @endif
    @endif

    {{-- Historial --}}
    @if ($tab === 'historial')
        <section class="flex flex-col gap-1 rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="mb-3 font-display text-lg font-semibold">Historial</h2>
            @php
                $eventos = collect();
                foreach ($alumno->predicciones as $p) {
                    $eventos->push(['fecha' => $p->created_at, 'titulo' => 'Riesgo calculado: '.$p->porcentaje().' %', 'detalle' => $p->corte->etiqueta(), 'color' => 'bg-orange-700']);
                }
                foreach ($alumno->intervenciones as $i) {
                    $eventos->push(['fecha' => $i->fecha, 'titulo' => $i->nombreTipo(), 'detalle' => ($i->tutor?->name ? $i->tutor->name.' · ' : '').$i->observaciones, 'color' => 'bg-acento-600']);
                }
                $eventos = $eventos->sortByDesc('fecha');
            @endphp
            @forelse ($eventos as $e)
                <div class="flex gap-4">
                    <div class="flex flex-col items-center"><span class="mt-1 h-3 w-3 rounded-full {{ $e['color'] }}"></span><span class="min-h-7 w-0.5 flex-1 bg-slate-200"></span></div>
                    <div class="flex flex-col gap-0.5 pb-4">
                        <span class="text-xs text-slate-600">{{ $e['fecha']?->translatedFormat('d M Y') }}</span>
                        <span class="font-semibold">{{ $e['titulo'] }}</span>
                        <span class="text-sm text-slate-700">{{ $e['detalle'] }}</span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-600">Sin movimientos registrados.</p>
            @endforelse
        </section>
    @endif
@endsection
