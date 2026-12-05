@extends('layouts.app')

@section('titulo', 'Alumnos')
@section('seccion', 'Administración')

@use('App\Http\Requests\Admin\AlumnoRequest')

@php
    $vacio = [
        'matricula' => '', 'nombre' => '', 'carrera_id' => '', 'semestre' => 1,
        'promedio_bachillerato' => '', 'puntaje_admision' => '', 'tipo_ingreso' => 'Examen', 'tutor_id' => '',
        'genero' => '', 'fecha_nacimiento' => '', 'estado_civil' => '', 'foraneo' => false, 'escolaridad_padres' => '',
    ];
@endphp

@section('acciones')
    <button type="button" class="btn-primario"
            data-modal="modal-alumno" data-titulo="Nuevo alumno" data-metodo="POST"
            data-accion="{{ route('admin.alumnos.store') }}"
            data-registro="{{ json_encode($vacio) }}">+ Nuevo alumno</button>
@endsection

@section('contenido')
    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <label class="flex flex-[1_1_240px] flex-col gap-1 text-xs text-slate-600">Buscar
                <input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Nombre o matrícula" class="campo">
            </label>
            <label class="flex flex-[0_1_200px] flex-col gap-1 text-xs text-slate-600">Carrera
                <select name="carrera_id" class="campo">
                    <option value="">Todas</option>
                    @foreach ($carreras as $carrera)
                        <option value="{{ $carrera->id }}" @selected(($filtros['carrera_id'] ?? null) == $carrera->id)>{{ $carrera->clave }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-[0_1_140px] flex-col gap-1 text-xs text-slate-600">Semestre
                <select name="semestre" class="campo">
                    <option value="">Todos</option>
                    @for ($s = 1; $s <= 12; $s++)
                        <option value="{{ $s }}" @selected(($filtros['semestre'] ?? null) == $s)>{{ $s }}°</option>
                    @endfor
                </select>
            </label>
            <label class="flex min-h-11 items-center gap-2 text-sm">
                <input type="checkbox" name="sin_tutor" value="1" class="h-4 w-4 accent-acento-600" @checked(request()->boolean('sin_tutor'))> Solo sin tutor
            </label>
            <button type="submit" class="btn-secundario">Filtrar</button>
        </form>

        <p class="text-sm text-slate-600">{{ $alumnos->total() }} alumnos</p>

        <div class="overflow-x-auto">
            <table class="tabla w-full min-w-[820px] border-collapse">
                <thead><tr><th>Matrícula</th><th>Nombre</th><th>Carrera</th><th>Sem.</th><th>Tutor</th><th>Código anónimo</th><th><span class="sr-only">Acciones</span></th></tr></thead>
                <tbody>
                @forelse ($alumnos as $alumno)
                    @php
                        $s = $alumno->datosSensibles;
                        $registro = [
                            ...$alumno->only('matricula', 'nombre', 'carrera_id', 'semestre', 'puntaje_admision', 'tipo_ingreso'),
                            'promedio_bachillerato' => $alumno->promedio_bachillerato,
                            'tutor_id' => $alumno->asignacionVigente?->tutor_id ?? '',
                            'genero' => $s?->genero ?? '',
                            'fecha_nacimiento' => $s?->fecha_nacimiento?->toDateString() ?? '',
                            'estado_civil' => $s?->estado_civil ?? '',
                            'foraneo' => (bool) $s?->foraneo,
                            'escolaridad_padres' => $s?->escolaridad_padres ?? '',
                        ];
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="tabular-nums text-slate-600">{{ $alumno->matricula }}</td>
                        <td class="font-semibold">{{ $alumno->nombre }}</td>
                        <td>{{ $alumno->carrera->clave }}</td>
                        <td>{{ $alumno->semestre }}°</td>
                        <td>
                            @if ($alumno->asignacionVigente)
                                {{ $alumno->asignacionVigente->tutor->name }}
                            @else
                                <span class="inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Sin tutor</span>
                            @endif
                        </td>
                        <td class="font-mono text-xs text-slate-600">{{ $alumno->codigo_anonimo }}</td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <button type="button" class="btn-chico"
                                        data-modal="modal-alumno" data-titulo="Editar alumno" data-metodo="PUT"
                                        data-accion="{{ route('admin.alumnos.update', $alumno) }}"
                                        data-registro="{{ json_encode($registro) }}">Editar</button>
                                <x-boton-eliminar :accion="route('admin.alumnos.destroy', $alumno)" texto="Dar de baja"
                                                  mensaje="¿Dar de baja a {{ $alumno->nombre }}? Su historial se conserva."/>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-slate-600">Ningún alumno coincide con los filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $alumnos->links() }}
    </section>

    <x-modal id="modal-alumno" titulo="Nuevo alumno" :accion="route('admin.alumnos.store')" ancho="max-w-3xl">
        <fieldset class="flex flex-col gap-4">
            <legend class="mb-3 text-sm font-semibold text-slate-900">Datos escolares</legend>
            <div class="grid grid-cols-[180px_1fr] gap-4">
                <x-campo nombre="matricula" etiqueta="Matrícula" requerido maxlength="20"/>
                <x-campo nombre="nombre" etiqueta="Nombre completo" requerido maxlength="120"/>
            </div>
            <div class="grid grid-cols-[1fr_120px] gap-4">
                <x-campo nombre="carrera_id" etiqueta="Carrera" requerido>
                    <select name="carrera_id" class="campo" required>
                        <option value="">Elige una carrera</option>
                        @foreach ($carreras as $carrera)
                            <option value="{{ $carrera->id }}" @selected(old('carrera_id') == $carrera->id)>{{ $carrera->clave }} · {{ $carrera->nombre }}</option>
                        @endforeach
                    </select>
                </x-campo>
                <x-campo nombre="semestre" etiqueta="Semestre" tipo="number" min="1" max="12" requerido/>
            </div>
            <div class="grid grid-cols-3 gap-4">
                <x-campo nombre="promedio_bachillerato" etiqueta="Promedio de bachillerato" tipo="number" step="0.01" min="0" max="10"/>
                <x-campo nombre="puntaje_admision" etiqueta="Puntaje de admisión" tipo="number" min="0" max="100"/>
                <x-campo nombre="tipo_ingreso" etiqueta="Tipo de ingreso">
                    <select name="tipo_ingreso" class="campo">
                        <option value="">Sin dato</option>
                        @foreach (AlumnoRequest::TIPOS_INGRESO as $tipo)
                            <option value="{{ $tipo }}" @selected(old('tipo_ingreso') === $tipo)>{{ $tipo }}</option>
                        @endforeach
                    </select>
                </x-campo>
            </div>
        </fieldset>

        <fieldset class="flex flex-col gap-4 border-t border-slate-100 pt-4">
            <legend class="mb-3 text-sm font-semibold text-slate-900">Tutor</legend>
            <x-campo nombre="tutor_id" etiqueta="Tutor asignado" ayuda="Debe ser de la misma carrera. Si lo cambias, el historial guarda quién lo atendía antes.">
                <select name="tutor_id" class="campo">
                    <option value="">Sin tutor</option>
                    @foreach ($tutores as $tutor)
                        <option value="{{ $tutor->id }}" @selected(old('tutor_id') == $tutor->id)>{{ $tutor->name }} ({{ $tutor->carrera?->clave }})</option>
                    @endforeach
                </select>
            </x-campo>
        </fieldset>

        <fieldset class="flex flex-col gap-4 rounded-xl border border-amber-200 bg-amber-50 p-4">
            <legend class="px-1 text-sm font-semibold text-amber-900">Datos protegidos</legend>
            <p class="text-xs text-amber-900">Solo se usan para auditar que el modelo no discrimine. Nunca se envían al modelo de IA ni al generador de planes.</p>
            <div class="grid grid-cols-3 gap-4">
                <x-campo nombre="genero" etiqueta="Género">
                    <select name="genero" class="campo">
                        <option value="">Sin dato</option>
                        @foreach (AlumnoRequest::GENEROS as $clave => $nombre)
                            <option value="{{ $clave }}" @selected(old('genero') === $clave)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </x-campo>
                <x-campo nombre="fecha_nacimiento" etiqueta="Fecha de nacimiento" tipo="date"/>
                <x-campo nombre="estado_civil" etiqueta="Estado civil" maxlength="20"/>
            </div>
            <div class="grid grid-cols-2 items-end gap-4">
                <x-campo nombre="escolaridad_padres" etiqueta="Escolaridad de los padres" maxlength="30"/>
                <label class="flex min-h-11 items-center gap-2 text-sm">
                    <input type="checkbox" name="foraneo" value="1" class="h-4 w-4 accent-acento-600" @checked(old('foraneo'))>
                    Es foráneo (vive fuera de su lugar de origen)
                </label>
            </div>
        </fieldset>
    </x-modal>
@endsection
