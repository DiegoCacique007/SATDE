@extends('layouts.app')

@section('titulo', auth()->user()->rol === 'tutor' ? 'Mis alumnos' : 'Alumnos')
@section('seccion', 'Tutoría')

@section('contenido')
    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
        <form method="GET" action="{{ route('alumnos.index') }}" class="grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
            <label class="col-span-2 flex flex-col gap-1 text-xs text-slate-600 sm:flex-[1_1_260px]">Buscar
                <input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Nombre o matrícula" class="campo">
            </label>
            <label class="flex flex-col gap-1 text-xs text-slate-600 sm:flex-[0_1_160px]">Semestre
                <select name="semestre" class="campo">
                    <option value="">Todos</option>
                    @for ($s = 1; $s <= 9; $s++)
                        <option value="{{ $s }}" @selected(($filtros['semestre'] ?? null) == $s)>{{ $s }}°</option>
                    @endfor
                </select>
            </label>
            <label class="flex flex-col gap-1 text-xs text-slate-600 sm:flex-[0_1_160px]">Nivel de riesgo
                <select name="nivel" class="campo">
                    <option value="">Todos</option>
                    <option value="alto" @selected(($filtros['nivel'] ?? null) === 'alto')>Alto</option>
                    <option value="medio" @selected(($filtros['nivel'] ?? null) === 'medio')>Medio</option>
                    <option value="bajo" @selected(($filtros['nivel'] ?? null) === 'bajo')>Bajo</option>
                </select>
            </label>
            <div class="col-span-2 flex gap-2 sm:col-span-1">
                <button type="submit" class="btn-primario flex-1 sm:flex-none">Filtrar</button>
                @if (array_filter($filtros))
                    <a href="{{ route('alumnos.index') }}" class="btn-secundario">Limpiar</a>
                @endif

            </div>
        </form>

        <p class="text-sm text-slate-600">{{ $alumnos->total() }} alumnos · ordenados de mayor a menor riesgo</p>

        {{-- Celular: tarjetas --}}
        <ul class="flex flex-col gap-3 md:hidden">
            @forelse ($alumnos as $alumno)
                <li>
                    <a href="{{ route('alumnos.show', $alumno) }}" class="flex flex-col gap-3 rounded-xl border border-slate-200 p-4 active:bg-slate-50">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="block truncate font-semibold">{{ $alumno->nombre }}</span>
                                <span class="text-xs text-slate-600">{{ $alumno->matricula }} · {{ $alumno->carrera->clave }} · {{ $alumno->semestre }}°</span>
                            </div>
                            <x-badge-riesgo :nivel="$alumno->nivel_actual"/>
                        </div>
                        <x-barra-riesgo :probabilidad="$alumno->prob_actual"/>
                        <div class="flex items-center justify-between text-xs text-slate-600">
                            <span>Tutor: {{ $alumno->asignacionVigente?->tutor?->name ?? 'Sin asignar' }}</span>
                            <span class="font-medium text-acento-800">Ver ficha →</span>
                        </div>
                    </a>
                </li>
            @empty
                <li class="rounded-xl border border-dashed border-slate-300 py-10 text-center text-sm text-slate-600">Ningún alumno coincide con los filtros.</li>
            @endforelse
        </ul>

        {{-- Tableta y computadora: tabla --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="tabla w-full border-collapse">

                <thead>
                <tr>
                    <th class="hidden lg:table-cell">Matrícula</th>
                    <th>Alumno</th>
                    <th class="hidden lg:table-cell">Carrera</th>
                    <th>Sem.</th>
                    <th>Probabilidad de abandono</th>
                    <th>Nivel</th>
                    <th class="hidden xl:table-cell">Tutor</th>
                    <th><span class="sr-only">Acción</span></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($alumnos as $alumno)
                    <tr class="hover:bg-slate-50">
                        <td class="hidden tabular-nums text-slate-600 lg:table-cell">{{ $alumno->matricula }}</td>
                        <td>
                            <span class="font-semibold">{{ $alumno->nombre }}</span>
                            <span class="block text-xs text-slate-500 lg:hidden">{{ $alumno->matricula }} · {{ $alumno->carrera->clave }}</span>
                        </td>
                        <td class="hidden lg:table-cell">{{ $alumno->carrera->clave }}</td>
                        <td>{{ $alumno->semestre }}°</td>
                        <td><x-barra-riesgo :probabilidad="$alumno->prob_actual"/></td>
                        <td><x-badge-riesgo :nivel="$alumno->nivel_actual"/></td>
                        <td class="hidden text-slate-700 xl:table-cell">{{ $alumno->asignacionVigente?->tutor?->name ?? 'Sin asignar' }}</td>
                        <td class="text-right">
                            <a href="{{ route('alumnos.show', $alumno) }}" class="btn-chico whitespace-nowrap">Ver ficha</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-10 text-center text-slate-600">Ningún alumno coincide con los filtros.</td></tr>
                @endforelse

                </tbody>
            </table>
        </div>

        {{ $alumnos->links() }}
    </section>
@endsection
