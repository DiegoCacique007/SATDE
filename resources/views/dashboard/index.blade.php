@extends('layouts.app')

@section('titulo', 'Panel general')
@section('seccion', 'Coordinación')

@section('contenido')
    @if (auth()->user()->rol === 'admin' && $carreras->count() > 1)
        <nav aria-label="Filtrar por carrera" class="flex flex-wrap gap-2">
            <a href="{{ route('dashboard') }}" @class(['flex min-h-11 items-center rounded-full border px-4 text-sm font-medium', 'border-slate-900 bg-slate-900 text-white' => ! $carreraId, 'border-slate-300 bg-white text-slate-700' => $carreraId])>Todas las carreras</a>
            @foreach ($carreras as $c)
                <a href="{{ route('dashboard', ['carrera' => $c->id]) }}" @class(['flex min-h-11 items-center rounded-full border px-4 text-sm font-medium', 'border-slate-900 bg-slate-900 text-white' => $carreraId === $c->id, 'border-slate-300 bg-white text-slate-700' => $carreraId !== $c->id])>{{ $c->clave }}</a>
            @endforeach
        </nav>
    @endif

    <div class="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-600">Alumnos activos</p>
            <p class="mt-2 font-display text-3xl font-semibold">{{ number_format($total) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-600">Riesgo alto</p>
            <p class="mt-2 font-display text-3xl font-semibold text-red-800">{{ $alto }}</p>
            <p class="mt-1 text-xs text-slate-600">{{ $total ? number_format($alto / $total * 100, 1) : 0 }} % del total</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-600">Riesgo medio</p>
            <p class="mt-2 font-display text-3xl font-semibold text-amber-800">{{ $medio }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-600">Intervenciones este mes</p>
            <p class="mt-2 font-display text-3xl font-semibold">{{ $intervencionesMes }}</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-4">
        <section class="flex min-w-0 flex-[3_1_420px] flex-col gap-4 rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-display text-lg font-semibold">Alumnos en riesgo alto por semestre</h2>
            @php $max = max(1, $porSemestre->max() ?? 1); @endphp
            @if ($porSemestre->isEmpty())
                <p class="text-sm text-slate-600">Aún no hay predicciones para este periodo.</p>
            @else
                <div class="flex h-56 items-end gap-2.5 border-b border-slate-300 px-1">
                    @foreach ($porSemestre as $semestre => $n)
                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5" title="{{ $n }} alumnos de {{ $semestre }}° semestre">
                            <span class="text-xs font-semibold text-slate-700">{{ $n }}</span>
                            <div class="w-full max-w-14 rounded-t-md bg-acento-600" style="height: {{ round($n / $max * 170) }}px"></div>
                        </div>
                    @endforeach
                </div>
                <div class="flex gap-2.5 px-1">
                    @foreach ($porSemestre as $semestre => $n)
                        <span class="flex-1 text-center text-xs text-slate-600">{{ $semestre }}°</span>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="flex min-w-0 flex-[2_1_320px] flex-col gap-3 rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-display text-lg font-semibold">Riesgo alto sin intervención</h2>
            <p class="text-sm text-slate-600">Requieren atención esta semana.</p>
            @forelse ($sinIntervencion as $a)
                <a href="{{ route('alumnos.show', $a) }}" class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 p-3 hover:bg-slate-50">
                    <span class="flex flex-col">
                        <span class="text-sm font-semibold">{{ $a->nombre }}</span>
                        <span class="text-xs text-slate-600">{{ $a->carrera->clave }} · {{ $a->semestre }}° semestre</span>
                    </span>
                    <x-badge-riesgo nivel="alto">{{ $a->prediccionActual?->porcentaje() }} %</x-badge-riesgo>
                </a>
            @empty
                <p class="text-sm text-slate-600">Todos los alumnos de riesgo alto ya tienen intervención.</p>
            @endforelse
        </section>
    </div>
@endsection
