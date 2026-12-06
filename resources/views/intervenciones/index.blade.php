@extends('layouts.app')

@section('titulo', 'Intervenciones')
@section('seccion', 'Tutoría')

@php
    $siguio = ['si' => 'Sí', 'parcial' => 'Parcial', 'no' => 'No'];
    $vacio = ['alumno_id' => '', 'tipo' => 'tutoria', 'fecha' => today()->format('Y-m-d'), 'fecha_seguimiento' => '',
              'plan_intervencion_id' => '', 'siguio_recomendacion' => '', 'observaciones' => ''];
@endphp

@section('acciones')
    <button type="button" class="btn-primario"
            data-modal="modal-intervencion" data-titulo="Registrar intervención" data-metodo="POST"
            data-accion="{{ route('intervenciones.store') }}"
            data-registro="{{ json_encode($vacio) }}">+ Registrar intervención</button>

    {{-- Viene desde la ficha o el menú: abre el formulario al cargar (si no hay errores pendientes) --}}
    @if ($abrirNueva && ! old('_modal'))
        <button type="button" hidden data-abrir-al-cargar
                data-modal="modal-intervencion" data-titulo="Registrar intervención" data-metodo="POST"
                data-accion="{{ route('intervenciones.store') }}"
                data-registro="{{ json_encode([...$vacio, 'alumno_id' => $alumnoInicial?->id ?? '']) }}"></button>
    @endif
@endsection

@section('contenido')
    {{-- Resumen --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['Este mes', $resumen['mes'], 'intervenciones registradas'],
            ['Seguimientos', $resumen['proximos'], 'en los próximos 7 días'],
            ['Con plan de IA', $resumen['con_plan'], 'siguen un plan generado'],
            ['Total', $resumen['total'], 'en tu alcance'],
        ] as [$titulo, $valor, $detalle])
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <span class="text-xs text-slate-600">{{ $titulo }}</span>
                <span class="block font-display text-3xl font-semibold tabular-nums">{{ $valor }}</span>
                <span class="text-xs text-slate-500">{{ $detalle }}</span>
            </div>
        @endforeach
    </div>

    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        {{-- Filtros --}}
        <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
            <label class="flex flex-col gap-1 text-xs text-slate-600 sm:flex-[1_1_240px]">Buscar
                <input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Nombre o matrícula" class="campo">
            </label>
            <label class="flex flex-col gap-1 text-xs text-slate-600 sm:flex-[0_1_200px]">Tipo
                <select name="tipo" class="campo">
                    <option value="">Todos</option>
                    @foreach (\App\Models\Intervencion::TIPOS as $clave => $nombre)
                        <option value="{{ $clave }}" @selected(($filtros['tipo'] ?? null) === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex min-h-11 items-center gap-2 text-sm">
                <input type="checkbox" name="seguimiento" value="pendiente" class="h-4 w-4 accent-acento-600" @checked(($filtros['seguimiento'] ?? null) === 'pendiente')>
                Solo con seguimiento pendiente
            </label>
            <div class="flex gap-2">
                <button type="submit" class="btn-secundario">Filtrar</button>
                @if (array_filter(\Illuminate\Support\Arr::only($filtros, ['q', 'tipo', 'seguimiento'])))
                    <a href="{{ route('intervenciones.index') }}" class="flex min-h-11 items-center px-2 text-sm text-acento-600 hover:underline">Limpiar</a>
                @endif
            </div>
        </form>

        {{-- Tabla --}}
        <div class="overflow-x-auto">
            <table class="tabla w-full min-w-[720px] border-collapse">
                <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Alumno</th>
                    <th>Tipo</th>
                    <th>Plan de IA</th>
                    <th>Seguimiento</th>
                    <th class="hidden lg:table-cell">Observaciones</th>
                    @unless (auth()->user()->rol === 'tutor')<th class="hidden md:table-cell">Tutor</th>@endunless
                    <th><span class="sr-only">Acciones</span></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($intervenciones as $intervencion)
                    <tr class="align-top hover:bg-slate-50">
                        <td class="whitespace-nowrap tabular-nums">{{ $intervencion->fecha->translatedFormat('d M Y') }}</td>
                        <td>
                            <a href="{{ route('alumnos.show', [$intervencion->alumno, 'tab' => 'historial']) }}" class="font-semibold hover:underline">{{ $intervencion->alumno->nombre }}</a>
                            <span class="block text-xs text-slate-600">{{ $intervencion->alumno->matricula }} · {{ $intervencion->alumno->carrera->clave }}</span>
                        </td>
                        <td>{{ $intervencion->nombreTipo() }}</td>
                        <td>
                            @if ($intervencion->plan)
                                <span class="block text-xs text-slate-700">{{ $intervencion->plan->prediccion->corte->etiqueta() }}</span>
                                @if ($intervencion->siguio_recomendacion)
                                    <span @class([
                                        'mt-1 inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                        'bg-green-100 text-green-800' => $intervencion->siguio_recomendacion === 'si',
                                        'bg-amber-100 text-amber-800' => $intervencion->siguio_recomendacion === 'parcial',
                                        'bg-slate-100 text-slate-700' => $intervencion->siguio_recomendacion === 'no',
                                    ])>Siguió: {{ $siguio[$intervencion->siguio_recomendacion] }}</span>
                                @endif
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($intervencion->fecha_seguimiento)
                                <span @class(['tabular-nums', 'font-semibold text-acento-800' => $intervencion->fecha_seguimiento->isFuture() || $intervencion->fecha_seguimiento->isToday()])>
                                    {{ $intervencion->fecha_seguimiento->translatedFormat('d M Y') }}
                                </span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="hidden max-w-xs lg:table-cell">
                            <p class="line-clamp-2 text-slate-700" title="{{ $intervencion->observaciones }}">{{ $intervencion->observaciones }}</p>
                        </td>
                        @unless (auth()->user()->rol === 'tutor')
                            <td class="hidden text-slate-700 md:table-cell">{{ $intervencion->tutor?->name ?? '—' }}</td>
                        @endunless
                        <td>
                            @can('update', $intervencion)
                                <div class="flex justify-end gap-2">
                                    <button type="button" class="btn-chico"
                                            data-modal="modal-intervencion" data-titulo="Editar intervención" data-metodo="PUT"
                                            data-accion="{{ route('intervenciones.update', $intervencion) }}"
                                            data-registro="{{ json_encode([
                                                ...$intervencion->only('alumno_id', 'tipo', 'plan_intervencion_id', 'siguio_recomendacion', 'observaciones'),
                                                'fecha' => $intervencion->fecha->format('Y-m-d'),
                                                'fecha_seguimiento' => $intervencion->fecha_seguimiento?->format('Y-m-d') ?? '',
                                            ]) }}">Editar</button>
                                    <x-boton-eliminar :accion="route('intervenciones.destroy', $intervencion)"
                                                      mensaje="¿Eliminar esta intervención con {{ $intervencion->alumno->nombre }}?"/>
                                </div>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-12 text-center text-slate-600">
                            Aún no hay intervenciones registradas.
                            <button type="button" class="ml-1 font-semibold text-acento-600 hover:underline"
                                    data-modal="modal-intervencion" data-titulo="Registrar intervención" data-metodo="POST"
                                    data-accion="{{ route('intervenciones.store') }}"
                                    data-registro="{{ json_encode($vacio) }}">Registrar la primera</button>
                        </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{ $intervenciones->links() }}
    </section>

    {{-- ===================== FORMULARIO (crear y editar) ===================== --}}
    <x-modal id="modal-intervencion" titulo="Registrar intervención" :accion="route('intervenciones.store')" ancho="max-w-2xl">
        <x-campo nombre="alumno_id" etiqueta="Alumno" requerido>
            <select name="alumno_id" class="campo" required>
                <option value="">Elige un alumno</option>
                @foreach ($alumnos as $a)
                    <option value="{{ $a->id }}" @selected(old('alumno_id', $alumnoInicial?->id) == $a->id)>{{ $a->nombre }} · {{ $a->matricula }}</option>
                @endforeach
            </select>
        </x-campo>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-campo nombre="tipo" etiqueta="Tipo" requerido>
                <select name="tipo" class="campo">
                    @foreach (\App\Models\Intervencion::TIPOS as $clave => $nombre)
                        <option value="{{ $clave }}" @selected(old('tipo', 'tutoria') === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </x-campo>
            <x-campo nombre="fecha" etiqueta="Fecha" tipo="date" requerido :max="today()->format('Y-m-d')"/>
            <x-campo nombre="fecha_seguimiento" etiqueta="Seguimiento" tipo="date" ayuda="Opcional: cuándo revisarlo."/>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-campo nombre="plan_intervencion_id" etiqueta="Plan de intervención" ayuda="Solo aparecen los planes del alumno elegido.">
                <select name="plan_intervencion_id" class="campo">
                    <option value="">Sin plan (intervención libre)</option>
                    @foreach ($planes as $plan)
                        <option value="{{ $plan->id }}" data-alumno="{{ $plan->prediccion->alumno_id }}" @selected(old('plan_intervencion_id') == $plan->id)>
                            Plan del {{ $plan->prediccion->corte->etiqueta() }} · {{ ucfirst($plan->estado) }}
                        </option>
                    @endforeach
                </select>
            </x-campo>
            <x-campo nombre="siguio_recomendacion" etiqueta="¿Siguió la recomendación?" ayuda="Se activa al elegir un plan.">
                <select name="siguio_recomendacion" class="campo">
                    <option value="">Sin registrar</option>
                    @foreach ($siguio as $clave => $nombre)
                        <option value="{{ $clave }}" @selected(old('siguio_recomendacion') === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </x-campo>
        </div>

        <x-campo nombre="observaciones" etiqueta="Observaciones" requerido ayuda="Qué se habló, acuerdos y siguientes pasos (mínimo 10 caracteres).">
            <textarea name="observaciones" rows="4" maxlength="2000" class="campo py-2.5" required>{{ old('observaciones') }}</textarea>
        </x-campo>
    </x-modal>

    <script>
        // Muestra solo los planes del alumno elegido y activa "¿Siguió…?" cuando hay plan
        (() => {
            const dialog = document.getElementById('modal-intervencion');
            const alumno = dialog.querySelector('[name=alumno_id]');
            const plan = dialog.querySelector('[name=plan_intervencion_id]');
            const siguio = dialog.querySelector('[name=siguio_recomendacion]');

            function actualizar() {
                plan.querySelectorAll('option[data-alumno]').forEach((opcion) => {
                    const delAlumno = opcion.dataset.alumno === alumno.value;
                    opcion.hidden = !delAlumno;
                    opcion.disabled = !delAlumno;
                });
                if (plan.selectedOptions[0]?.disabled) plan.value = '';
                siguio.disabled = !plan.value;
                if (!plan.value) siguio.value = '';
            }

            alumno.addEventListener('change', actualizar);
            plan.addEventListener('change', actualizar);
            // Se vuelve a calcular cada vez que el modal se abre (nuevo, editar o con errores)
            new MutationObserver(actualizar).observe(dialog, { attributes: true, attributeFilter: ['open'] });
            actualizar();
        })();
    </script>
@endsection
