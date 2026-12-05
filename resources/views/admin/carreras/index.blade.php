@extends('layouts.app')

@section('titulo', 'Carreras')
@section('seccion', 'Administración')

@section('acciones')
    <button type="button" class="btn-primario"
            data-modal="modal-carrera" data-titulo="Nueva carrera" data-metodo="POST"
            data-accion="{{ route('admin.carreras.store') }}"
            data-registro="{{ json_encode(['clave' => '', 'nombre' => '', 'activa' => true]) }}">+ Nueva carrera</button>
@endsection

@section('contenido')
    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="overflow-x-auto">
            <table class="tabla w-full min-w-[640px] border-collapse">
                <thead>
                <tr><th>Clave</th><th>Nombre</th><th>Alumnos</th><th>Usuarios</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr>
                </thead>
                <tbody>
                @forelse ($carreras as $carrera)
                    <tr class="hover:bg-slate-50">
                        <td class="font-semibold">{{ $carrera->clave }}</td>
                        <td>{{ $carrera->nombre }}</td>
                        <td class="tabular-nums">{{ $carrera->alumnos_count }}</td>
                        <td class="tabular-nums">{{ $carrera->usuarios_count }}</td>
                        <td><x-estado :activo="$carrera->activa" si="Activa" no="Inactiva"/></td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <button type="button" class="btn-chico"
                                        data-modal="modal-carrera" data-titulo="Editar carrera" data-metodo="PUT"
                                        data-accion="{{ route('admin.carreras.update', $carrera) }}"
                                        data-registro="{{ json_encode($carrera->only('clave', 'nombre', 'activa')) }}">Editar</button>
                                <x-boton-eliminar :accion="route('admin.carreras.destroy', $carrera)"
                                                  mensaje="¿Eliminar la carrera {{ $carrera->clave }}?"/>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-slate-600">Aún no hay carreras registradas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <x-modal id="modal-carrera" titulo="Nueva carrera" :accion="route('admin.carreras.store')">
        <div class="grid grid-cols-[140px_1fr] gap-4">
            <x-campo nombre="clave" etiqueta="Clave" requerido maxlength="10" placeholder="ISC"/>
            <x-campo nombre="nombre" etiqueta="Nombre" requerido maxlength="120" placeholder="Ingeniería en Sistemas Computacionales"/>
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="activa" value="1" class="h-4 w-4 accent-acento-600" @checked(old('activa', true))>
            Carrera activa (aparece al registrar alumnos y usuarios)
        </label>
    </x-modal>
@endsection
