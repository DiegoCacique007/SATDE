@extends('layouts.app')

@section('titulo', 'Usuarios y roles')
@section('seccion', 'Administración')

@section('acciones')
    <button type="button" class="btn-primario"
            data-modal="modal-usuario" data-titulo="Nuevo usuario" data-metodo="POST"
            data-accion="{{ route('admin.usuarios.store') }}"
            data-registro="{{ json_encode(['name' => '', 'email' => '', 'rol' => 'tutor', 'carrera_id' => '', 'password' => '', 'activo' => true]) }}">+ Nuevo usuario</button>
@endsection

@section('contenido')
    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <label class="flex flex-[1_1_260px] flex-col gap-1 text-xs text-slate-600">Buscar
                <input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Nombre o correo" class="campo">
            </label>
            <label class="flex flex-[0_1_200px] flex-col gap-1 text-xs text-slate-600">Rol
                <select name="rol" class="campo">
                    <option value="">Todos</option>
                    @foreach (\App\Models\User::ROLES as $clave => $nombre)
                        <option value="{{ $clave }}" @selected(($filtros['rol'] ?? null) === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="btn-secundario">Filtrar</button>
        </form>

        <div class="overflow-x-auto">
            <table class="tabla w-full min-w-[760px] border-collapse">
                <thead><tr><th>Usuario</th><th>Rol</th><th>Carrera</th><th>Alumnos asignados</th><th>Estado</th><th><span class="sr-only">Acciones</span></th></tr></thead>
                <tbody>
                @forelse ($usuarios as $usuario)
                    <tr class="hover:bg-slate-50">
                        <td>
                            <span class="block font-semibold">{{ $usuario->name }}</span>
                            <span class="text-xs text-slate-600">{{ $usuario->email }}</span>
                        </td>
                        <td>{{ $usuario->nombreRol() }}</td>
                        <td>{{ $usuario->carrera?->clave ?? '—' }}</td>
                        <td class="tabular-nums">{{ $usuario->rol === 'tutor' ? $usuario->tutorados_count : '—' }}</td>
                        <td><x-estado :activo="$usuario->activo"/></td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <button type="button" class="btn-chico"
                                        data-modal="modal-usuario" data-titulo="Editar usuario" data-metodo="PUT"
                                        data-accion="{{ route('admin.usuarios.update', $usuario) }}"
                                        data-registro="{{ json_encode([...$usuario->only('name', 'email', 'rol', 'carrera_id', 'activo'), 'password' => '']) }}">Editar</button>
                                @unless ($usuario->is(auth()->user()))
                                    <x-boton-eliminar :accion="route('admin.usuarios.destroy', $usuario)" texto="Dar de baja"
                                                      mensaje="¿Dar de baja a {{ $usuario->name }}? Su historial se conserva."/>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-slate-600">Ningún usuario coincide con la búsqueda.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $usuarios->links() }}
    </section>

    <x-modal id="modal-usuario" titulo="Nuevo usuario" :accion="route('admin.usuarios.store')">
        <x-campo nombre="name" etiqueta="Nombre completo" requerido maxlength="120"/>
        <x-campo nombre="email" etiqueta="Correo institucional" tipo="email" requerido/>
        <div class="grid grid-cols-2 gap-4">
            <x-campo nombre="rol" etiqueta="Rol" requerido>
                <select name="rol" class="campo">
                    @foreach (\App\Models\User::ROLES as $clave => $nombre)
                        <option value="{{ $clave }}" @selected(old('rol', 'tutor') === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </x-campo>
            <x-campo nombre="carrera_id" etiqueta="Carrera" ayuda="No aplica para administradores.">
                <select name="carrera_id" class="campo">
                    <option value="">Sin carrera</option>
                    @foreach ($carreras as $carrera)
                        <option value="{{ $carrera->id }}" @selected(old('carrera_id') == $carrera->id)>{{ $carrera->clave }} · {{ $carrera->nombre }}</option>
                    @endforeach
                </select>
            </x-campo>
        </div>
        <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="new-password"
                 ayuda="Mínimo 8 caracteres. Al editar, déjala vacía para no cambiarla."/>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="activo" value="1" class="h-4 w-4 accent-acento-600" @checked(old('activo', true))>
            Cuenta activa (puede iniciar sesión)
        </label>
    </x-modal>
@endsection
