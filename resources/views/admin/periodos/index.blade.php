@extends('layouts.app')

@section('titulo', 'Periodos y cortes')
@section('seccion', 'Administración')

@section('acciones')
    <button type="button" class="btn-primario"
            data-modal="modal-periodo" data-titulo="Nuevo periodo" data-metodo="POST"
            data-accion="{{ route('admin.periodos.store') }}"
            data-registro="{{ json_encode(['nombre' => '', 'fecha_inicio' => '', 'fecha_fin' => '']) }}">+ Nuevo periodo</button>
@endsection

@section('contenido')
    <p class="text-sm text-slate-600">El <b>corte actual</b> es el que usan la lista de alumnos, el panel y el modelo de IA. Solo puede haber uno.</p>

    @forelse ($periodos as $periodo)
        <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-xl font-semibold">{{ $periodo->nombre }}</h2>
                    <p class="text-sm text-slate-600">{{ $periodo->fecha_inicio->translatedFormat('d M Y') }} al {{ $periodo->fecha_fin->translatedFormat('d M Y') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn-chico"
                            data-modal="modal-corte" data-titulo="Nuevo corte · {{ $periodo->nombre }}" data-metodo="POST"
                            data-accion="{{ route('admin.cortes.store', $periodo) }}"
                            data-registro="{{ json_encode(['numero' => $periodo->cortes->max('numero') + 1, 'fecha_corte' => '']) }}">+ Agregar corte</button>
                    <button type="button" class="btn-chico"
                            data-modal="modal-periodo" data-titulo="Editar periodo" data-metodo="PUT"
                            data-accion="{{ route('admin.periodos.update', $periodo) }}"
                            data-registro="{{ json_encode(['nombre' => $periodo->nombre, 'fecha_inicio' => $periodo->fecha_inicio->toDateString(), 'fecha_fin' => $periodo->fecha_fin->toDateString()]) }}">Editar</button>
                    <x-boton-eliminar :accion="route('admin.periodos.destroy', $periodo)" mensaje="¿Eliminar el periodo {{ $periodo->nombre }} y sus cortes?"/>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="tabla w-full min-w-[640px] border-collapse">
                    <thead><tr><th>Corte</th><th>Fecha de cierre</th><th>Registros</th><th>Predicciones</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr></thead>
                    <tbody>
                    @foreach ($periodo->cortes as $corte)
                        <tr @class(['bg-acento-50' => $corte->es_actual])>
                            <td class="font-semibold">{{ $corte->nombre() }}</td>
                            <td>{{ $corte->fecha_corte->translatedFormat('d M Y') }}</td>
                            <td class="tabular-nums">{{ $corte->registros_count }}</td>
                            <td class="tabular-nums">{{ $corte->predicciones_count }}</td>
                            <td>
                                @if ($corte->es_actual)
                                    <span class="inline-block rounded-full bg-acento-600 px-2.5 py-0.5 text-xs font-semibold text-white">Corte actual</span>
                                @else
                                    <form method="POST" action="{{ route('admin.cortes.actual', $corte) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn-chico">Marcar como actual</button>
                                    </form>
                                @endif
                            </td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <button type="button" class="btn-chico"
                                            data-modal="modal-corte" data-titulo="Editar corte · {{ $periodo->nombre }}" data-metodo="PUT"
                                            data-accion="{{ route('admin.cortes.update', $corte) }}"
                                            data-registro="{{ json_encode(['numero' => $corte->numero, 'fecha_corte' => $corte->fecha_corte->toDateString()]) }}">Editar</button>
                                    <x-boton-eliminar :accion="route('admin.cortes.destroy', $corte)" mensaje="¿Eliminar {{ $corte->nombre() }} de {{ $periodo->nombre }}?"/>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <section class="rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-600">Aún no hay periodos. Crea el primero con «Nuevo periodo».</section>
    @endforelse

    <x-modal id="modal-periodo" titulo="Nuevo periodo" :accion="route('admin.periodos.store')">
        <x-campo nombre="nombre" etiqueta="Nombre" requerido maxlength="20" placeholder="2027-A" ayuda="Formato AAAA-L. Al crearlo se agrega su corte de inscripción."/>
        <div class="grid grid-cols-2 gap-4">
            <x-campo nombre="fecha_inicio" etiqueta="Fecha de inicio" tipo="date" requerido/>
            <x-campo nombre="fecha_fin" etiqueta="Fecha de fin" tipo="date" requerido/>
        </div>
    </x-modal>

    <x-modal id="modal-corte" titulo="Nuevo corte" accion="#">
        <div class="grid grid-cols-2 gap-4">
            <x-campo nombre="numero" etiqueta="Número de corte" tipo="number" min="0" max="4" requerido ayuda="0 = inscripción"/>
            <x-campo nombre="fecha_corte" etiqueta="Fecha de cierre de calificaciones" tipo="date" requerido/>
        </div>
    </x-modal>
@endsection
