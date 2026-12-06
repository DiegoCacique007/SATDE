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
    <section class="flex flex-col gap-5 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:p-5">
        <div class="flex min-w-0 items-center gap-4">
            <span class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-acento-100 font-display text-lg font-semibold text-acento-800 sm:h-14 sm:w-14 sm:text-xl">{{ $alumno->iniciales() }}</span>
            <div class="min-w-0">
                <h2 class="font-display text-xl font-semibold sm:text-2xl">{{ $alumno->nombre }}</h2>
                <p class="text-sm text-slate-600">{{ $alumno->matricula }} · {{ $alumno->carrera->clave }} · {{ $alumno->semestre }}° semestre · Tutor: {{ $alumno->asignacionVigente?->tutor?->name ?? 'Sin asignar' }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-4 sm:justify-end sm:gap-5 sm:border-0 sm:pt-0">
            <div class="flex flex-col items-start sm:items-end">
                <span class="text-xs text-slate-600">Probabilidad de abandono</span>
                <span class="font-display text-4xl font-semibold leading-tight {{ $colorPct }}">{{ $pct !== null ? $pct.' %' : '—' }}</span>
                <x-badge-riesgo :nivel="$prediccion?->nivel">
                    @if ($prediccion)
                        Riesgo {{ $prediccion->nivel }} @if ($cambio !== null) ·{{ $cambio > 0 ? '▲ +'.$cambio : ($cambio < 0 ? '▼ '.$cambio : 'sin cambio') }} pts @endif
                    @endif
                </x-badge-riesgo>

            </div>
            <a href="{{ route('intervenciones.create', ['alumno' => $alumno->id]) }}" class="btn-primario w-full sm:w-auto">Registrar intervención</a>
        </div>
    </section>

    {{-- Pestañas --}}
    <nav aria-label="Secciones de la ficha" class="-mx-4 flex gap-1 overflow-x-auto border-b border-slate-200 px-4 sm:mx-0 sm:px-0">
        @foreach ($tabs as $clave => $nombre)
            <a href="{{ route('alumnos.show', [$alumno, 'tab' => $clave]) }}"
               @if ($tab === $clave) aria-current="page" @endif
                @class(['flex min-h-11 flex-none items-center whitespace-nowrap border-b-[3px] px-3 text-sm sm:px-4',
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
                    <dl class="grid grid-cols-2 gap-4 sm:grid-cols-3">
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
                    <div class="flex h-44 items-end gap-3 border-b border-slate-300 px-3 sm:gap-6">
                        @foreach ($alumno->predicciones as $p)
                            @php $c = match ($p->nivel) { 'alto' => 'bg-orange-700', 'medio' => 'bg-amber-600', default => 'bg-green-600' }; @endphp
                            <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                                <span class="text-sm font-semibold">{{ $p->porcentaje() }} %</span>
                                <div class="w-full max-w-16 rounded-t-md {{ $c }}" style="height: {{ round($p->probabilidad * 140) }}px"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex gap-3 px-3 sm:gap-6">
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
        <section class="flex flex-col gap-5 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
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
                @php
                    $puntos = $factores->mapWithKeys(fn ($f) => [$f->id => $prediccion->puntos($f->impacto)]);
                    $maxPuntos = max(0.5, $puntos->map(fn ($v) => abs($v))->max());
                    $cambioTotal = ($prediccion->probabilidad - ($prediccion->valor_base ?? 0)) * 100;
                    $explicado = $puntos->sum();
                @endphp
                <div class="flex flex-col gap-2.5">
                    @foreach ($factores as $f)
                        @php
                            $pts = $puntos[$f->id];
                            $ancho = round(abs($pts) / $maxPuntos * 100);
                        @endphp

                        <div class="grid grid-cols-[minmax(0,1.4fr)_1fr_1fr_64px] items-center sm:grid-cols-[240px_1fr_1fr_64px]">
                            <span class="pr-3 text-sm">{{ $f->etiqueta }} <span class="text-slate-600">({{ $f->valor }})</span></span>
                            <div class="flex h-7 items-center justify-end border-r border-slate-400">
                                @if ($pts < 0)<div class="h-5 rounded-l bg-blue-600" style="width: {{ $ancho }}%"></div>@endif
                            </div>
                            <div class="flex h-7 items-center">
                                @if ($pts > 0)<div class="h-5 rounded-r bg-orange-700" style="width: {{ $ancho }}%"></div>@endif
                            </div>
                            <span @class(['text-right text-sm font-semibold tabular-nums', 'text-orange-800' => $pts > 0, 'text-blue-700' => $pts <= 0])>{{ $pts > 0 ? '+' : '−' }}{{ abs(round($pts)) }} pts</span>
                        </div>
                    @endforeach
                </div>
                @if ($prediccion->valor_base !== null)
                    <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-700">
                        Del promedio ({{ round($prediccion->valor_base * 100) }} %) a su riesgo actual ({{ $prediccion->porcentaje() }} %) hay
                        <b>{{ $cambioTotal >= 0 ? '+' : '−' }}{{ abs(round($cambioTotal)) }} puntos</b>.
                        Estos {{ $factores->count() }} factores explican {{ $explicado >= 0 ? '+' : '−' }}{{ abs(round($explicado)) }};
                        el resto se reparte entre variables con menos peso.
                    </p>
                @endif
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
        @php
            $plan = $prediccion?->planes->sortByDesc('id')->first();
            $vigente = $plan && $plan->estado !== 'descartado' ? $plan : null;
            $tieneDatos = $prediccion && ($prediccion->factores->isNotEmpty() || $prediccion->contrafactuales->isNotEmpty());
            $estados = [
                'generado' => ['Pendiente de revisión', 'bg-amber-100 text-amber-800'],
                'aceptado' => ['Aceptado', 'bg-green-100 text-green-800'],
                'editado' => ['Editado y aceptado', 'bg-blue-100 text-blue-800'],
            ];
        @endphp


        @if ($vigente)
            <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold">Plan de intervención</h2>
                        <p class="text-xs text-slate-600">
                            Generado con {{ $vigente->modelo_llm }} el {{ $vigente->created_at->translatedFormat('d M Y, H:i') }}
                            @if ($vigente->tiempo_respuesta_ms) · {{ round($vigente->tiempo_respuesta_ms / 1000, 1) }} s @endif
                        </p>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $estados[$vigente->estado][1] }}">{{ $estados[$vigente->estado][0] }}</span>
                </div>

                @foreach ($vigente->recomendaciones as $rec)
                    <div class="flex gap-3 rounded-xl border border-slate-200 p-3 sm:gap-3.5 sm:p-4">
                        <span class="flex h-8 w-8 flex-none items-center justify-center rounded-lg bg-acento-100 font-semibold text-acento-800">{{ $rec->orden }}</span>
                        <div class="flex min-w-0 flex-1 flex-col gap-1.5">
                            <h3 class="font-display font-semibold">{{ $rec->titulo }}</h3>
                            <p class="text-sm leading-relaxed text-slate-700">{{ $rec->detalle }}</p>
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                @if ($rec->plazo)<span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-slate-700">Plazo: {{ $rec->plazo }}</span>@endif
                                <span class="rounded-full bg-orange-100 px-2.5 py-0.5 text-orange-800">
                                    @if ($rec->tipo_fuente === 'shap')
                                        Atiende: {{ $rec->factor?->etiqueta ?? 'factor SHAP' }}
                                    @else
                                        Escenario: {{ $rec->contrafactual?->titulo ?? 'contrafactual' }}
                                    @endif
                                </span>
                                @if ($vigente->estado === 'generado')
                                    <label class="ml-auto flex items-center gap-1.5 text-slate-600">Calificación
                                        <select name="calificaciones[{{ $rec->id }}]" form="form-decision" class="campo h-8 w-24 py-0 text-xs">
                                            <option value="">—</option>

                                            @for ($i = 5; $i >= 1; $i--)
                                                <option value="{{ $i }}">{{ str_repeat('★', $i) }}</option>
                                            @endfor
                                        </select>
                                    </label>
                                @elseif ($rec->calificacion_tutor)
                                    <span class="ml-auto text-amber-600" title="Calificación del tutor">{{ str_repeat('★', $rec->calificacion_tutor) }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach

                @if ($vigente->estado === 'generado')
                    {{-- Revisión del tutor --}}
                    <form method="POST" action="{{ route('planes.decidir', $vigente) }}" id="form-decision" class="flex flex-col gap-3 rounded-xl bg-slate-50 p-4">
                        @csrf
                        @method('PATCH')
                        <label class="flex flex-col gap-1 text-sm font-medium text-slate-700">Notas para el expediente (opcional)
                            <textarea name="notas_tutor" rows="2" maxlength="2000" class="campo py-2" placeholder="Por qué lo aceptas o descartas, ajustes que harás…">{{ old('notas_tutor') }}</textarea>
                        </label>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" name="decision" value="aceptado" class="btn-primario flex-1 sm:flex-none">Aceptar plan</button>
                            <button type="submit" name="decision" value="descartado" class="btn-secundario flex-1 sm:flex-none">Descartar</button>
                        </div>
                    </form>

                    <details class="group rounded-xl border border-slate-200">
                        <summary class="flex min-h-11 cursor-pointer items-center px-4 text-sm font-semibold text-acento-800">Editar recomendaciones antes de aceptar</summary>
                        <form method="POST" action="{{ route('planes.update', $vigente) }}" class="flex flex-col gap-4 border-t border-slate-200 p-4">
                            @csrf
                            @method('PUT')

                            @foreach ($vigente->recomendaciones as $rec)
                                <fieldset class="flex flex-col gap-2">
                                    <legend class="mb-1 text-sm font-semibold">Recomendación {{ $rec->orden }}</legend>
                                    <input name="recomendaciones[{{ $rec->id }}][titulo]" value="{{ $rec->titulo }}" maxlength="150" required class="campo" aria-label="Título">
                                    <textarea name="recomendaciones[{{ $rec->id }}][detalle]" rows="3" maxlength="2000" required class="campo py-2" aria-label="Detalle">{{ $rec->detalle }}</textarea>
                                    <input name="recomendaciones[{{ $rec->id }}][plazo]" value="{{ $rec->plazo }}" maxlength="60" class="campo sm:w-64" placeholder="Plazo" aria-label="Plazo">
                                </fieldset>
                            @endforeach
                            <button type="submit" class="btn-primario w-full sm:w-auto sm:self-start">Guardar cambios y aceptar</button>
                        </form>
                    </details>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-slate-50 p-4 text-sm">
                        <p class="text-slate-700">
                            Revisado el {{ $vigente->decidido_en?->translatedFormat('d M Y') }}.
                            @if ($vigente->notas_tutor) <span class="text-slate-600">Notas: {{ $vigente->notas_tutor }}</span> @endif
                        </p>
                        <a href="{{ route('intervenciones.create', ['alumno' => $alumno->id]) }}" class="btn-secundario">Registrar intervención</a>
                    </div>
                @endif

                <p class="text-xs text-slate-600">Generado por IA a partir de los factores y escenarios del alumno, sin datos personales. Revísalo antes de aplicarlo.</p>
            </section>
        @else
            <section class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center sm:p-10">
                <h2 class="font-display text-lg font-semibold">Plan de intervención con IA</h2>
                <p class="max-w-xl text-sm text-slate-600">
                    La IA redacta recomendaciones a partir de los factores que suben el riesgo y de los escenarios de este alumno.
                    Cada recomendación indica de qué dato sale, y tú decides si la aceptas, la editas o la descartas.
                    @if ($plan) El plan anterior fue descartado; puedes generar uno nuevo. @endif
                </p>
                @if ($tieneDatos)

                    <form method="POST" action="{{ route('planes.store', $alumno) }}"
                          onsubmit="const b = this.querySelector('button'); b.disabled = true; b.textContent = 'Generando… (puede tardar hasta un minuto)';">
                        @csrf
                        <button type="submit" class="btn-primario">Generar plan con IA</button>
                    </form>
                @else
                    <p class="text-sm text-slate-500">Primero hay que calcular el riesgo de este alumno con el modelo de IA.</p>
                @endif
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
