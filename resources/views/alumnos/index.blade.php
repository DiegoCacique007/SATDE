@extends('layouts.app')

@section('titulo', auth()->user()->rol === 'tutor' ? 'Mis alumnos' : 'Alumnos')
@section('seccion', 'Tutoría')

@section('contenido')
    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
        <form method="GET" action="{{ route('alumnos.index') }}" class="flex flex-wrap items-end gap-3">
            <label class="flex flex-[1_1_260px] flex-col gap-1 text-xs text-slate-600">Buscar
                <input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Nombre o matrícula"
                       class="min-h-11 rounded-lg border border-slate-300 px-3 text-sm text-slate-900">
            </label>
            <label class="flex flex-[0_1_160px] flex-col gap-1 text-xs text-slate-600">Semestre
                <select name="semestre" class="min-h-11 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900">
                    <option value="">Todos</option>
                    @for ($s = 1; $s <= 9; $s++)
                        <option value="{{ $s }}" @selected(($filtros['semestre'] ?? null) == $s)>{{ $s }}°</option>
                    @endfor
                </select>
            </label>
            <label class="flex flex-[0_1_160px] flex-col gap-1 text-xs text-slate-600">Nivel de riesgo
                <select name="nivel" class="min-h-11 rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900">
                    <option value="">Todos</option>
                    <option value="alto" @selected(($filtros['nivel'] ?? null) === 'alto')>Alto</option>
                    <option value="medio" @selected(($filtros['nivel'] ?? null) === 'medio')>Medio</option>
                    <option value="bajo" @selected(($filtros['nivel'] ?? null) === 'bajo')>Bajo</option>
                </select>
            </label>
            <button type="submit" class="min-h-11 rounded-lg bg-acento-600 px-5 text-sm font-semibold text-white hover:bg-acento-800">Filtrar</button>
            @if (array_filter($filtros))
                <a href="{{ route('alumnos.index') }}" class="flex min-h-11 items-center px-2 text-sm text-acento-600 hover:underline">Limpiar</a>
            @endif
        </form>

        <p class="text-sm text-slate-600">{{ $alumnos->total() }} alumnos · ordenados de mayor a menor riesgo</p>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] border-collapse text-sm">
                <thead>
                <tr class="border-b border-slate-200 text-left text-xs text-slate-600">
                    <th class="px-3 py-2.5 font-medium">Matrícula</th>
                    <th class="px-3 py-2.5 font-medium">Alumno</th>
                    <th class="px-3 py-2.5 font-medium">Carrera</th>
                    <th class="px-3 py-2.5 font-medium">Sem.</th>
                    <th class="px-3 py-2.5 font-medium">Probabilidad de abandono</th>
                    <th class="px-3 py-2.5 font-medium">Nivel</th>
                    <th class="px-3 py-2.5 font-medium">Tutor</th>
                    <th class="px-3 py-2.5"><span class="sr-only">Acción</span></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($alumnos as $alumno)
                    <tr class="border-b border-slate-100 hover:bg-slate-50">
                        <td class="px-3 py-3 tabular-nums text-slate-600">{{ $alumno->matricula }}</td>
                        <td class="px-3 py-3 font-semibold">{{ $alumno->nombre }}</td>
                        <td class="px-3 py-3">{{ $alumno->carrera->clave }}</td>
                        <td class="px-3 py-3">{{ $alumno->semestre }}°</td>
                        <td class="px-3 py-3"><x-barra-riesgo :probabilidad="$alumno->prob_actual"/></td>
                        <td class="px-3 py-3"><x-badge-riesgo :nivel="$alumno->nivel_actual"/></td>
                        <td class="px-3 py-3 text-slate-700">{{ $alumno->asignacionVigente?->tutor?->name ?? 'Sin asignar' }}</td>
                        <td class="px-3 py-3">
                            <a href="{{ route('alumnos.show', $alumno) }}" class="inline-flex min-h-9 items-center whitespace-nowrap rounded-lg border border-slate-300 px-3 text-xs font-medium hover:bg-slate-100">Ver ficha</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-3 py-10 text-center text-slate-600">Ningún alumno coincide con los filtros.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{ $alumnos->links() }}
    </section>
@endsection
