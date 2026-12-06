@extends('layouts.app')

@section('titulo', 'Alertas')
@section('seccion', 'Tutoría')

@section('acciones')
    @if ($misNuevas)
        <form method="POST" action="{{ route('alertas.vistas') }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn-secundario">Marcar todas como vistas</button>
        </form>
    @endif
@endsection

@section('contenido')
    @php
        $pestanas = ['nuevas' => 'Nuevas', 'vistas' => 'Vistas', 'todas' => 'Todas'];
        $tipos = ['riesgo_alto' => 'Riesgo alto', 'aumento' => 'Aumento de riesgo'];
    @endphp

    <section class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">

        {{-- Pestañas y filtro --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <nav aria-label="Estado de las alertas" class="flex gap-1 overflow-x-auto rounded-xl bg-slate-100 p-1">
                @foreach ($pestanas as $clave => $nombre)
                    <a href="{{ route('alertas.index', array_filter(['estado' => $clave, 'tipo' => $filtros['tipo'] ?? null])) }}"
                       @if ($estado === $clave) aria-current="page" @endif
                        @class([
                            'flex min-h-9 items-center gap-2 whitespace-nowrap rounded-lg px-3 text-sm',
                            'bg-white font-semibold text-slate-900 shadow-sm' => $estado === $clave,

                            'text-slate-600 hover:text-slate-900' => $estado !== $clave,
                        ])>
                        {{ $nombre }}
                        <span @class([
                            'rounded-full px-1.5 text-[11px] font-semibold tabular-nums',
                            'bg-orange-700 text-white' => $clave === 'nuevas' && $conteos['nuevas'] > 0,
                            'bg-slate-200 text-slate-700' => ! ($clave === 'nuevas' && $conteos['nuevas'] > 0),
                        ])>{{ $conteos[$clave] }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="GET" class="flex items-center gap-2">
                <input type="hidden" name="estado" value="{{ $estado }}">
                <label for="tipo" class="sr-only">Tipo de alerta</label>
                <select id="tipo" name="tipo" class="campo sm:w-52" onchange="this.form.submit()">
                    <option value="">Todos los tipos</option>
                    @foreach ($tipos as $clave => $nombre)
                        <option value="{{ $clave }}" @selected(($filtros['tipo'] ?? null) === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" class="btn-secundario">Filtrar</button></noscript>
            </form>
        </div>

        {{-- Lista --}}
        <ul class="flex flex-col gap-3">
            @forelse ($alertas as $alerta)
                @php
                    $prediccion = $alerta->prediccion;
                    $alumno = $prediccion->alumno;
                    $anterior = $alerta->prediccionAnterior;

                    $esAlto = $alerta->tipo === 'riesgo_alto';
                    $nueva = ! $alerta->vista_en;
                @endphp
                <li @class([
                    'flex flex-col gap-4 rounded-xl border p-4 sm:flex-row sm:items-center',
                    'border-orange-200 bg-orange-50/40' => $nueva,
                    'border-slate-200' => ! $nueva,
                ])>
                    {{-- Ícono por tipo --}}
                    <span @class([
                        'flex h-11 w-11 flex-none items-center justify-center rounded-xl',
                        'bg-red-100 text-red-700' => $esAlto,
                        'bg-amber-100 text-amber-700' => ! $esAlto,
                    ]) aria-hidden="true">
                        @if ($esAlto)
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>
                        @else
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 7-8.5 8.5-5-5L2 17"/><path d="M16 7h6v6"/></svg>
                        @endif
                    </span>

                    {{-- Alumno y motivo --}}
                    <div class="flex min-w-0 flex-1 flex-col gap-1">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="font-semibold">{{ $alumno->nombre }}</span>
                            <span class="text-xs text-slate-600">{{ $alumno->matricula }} · {{ $alumno->carrera->clave }} · {{ $alumno->semestre }}°</span>
                            @if ($nueva)
                                <span class="rounded-full bg-orange-700 px-2 py-0.5 text-[11px] font-semibold text-white">Nueva</span>
                            @endif
                        </div>
                        <p class="text-sm text-slate-700">{{ $alerta->motivo }}</p>
                        <p class="text-xs text-slate-500">

                            {{ $tipos[$alerta->tipo] }} · {{ $prediccion->corte->etiqueta() }} · {{ $alerta->created_at->diffForHumans() }}
                            @unless (auth()->user()->rol === 'tutor')
                                · Tutor: {{ $alerta->tutor?->name ?? '—' }}
                            @endunless
                        </p>
                    </div>

                    {{-- Riesgo antes y ahora --}}
                    <div class="flex items-center gap-3 sm:flex-col sm:items-end sm:gap-1">
                        <span class="flex items-baseline gap-1.5 tabular-nums">
                            @if ($anterior)
                                <span class="text-sm text-slate-500">{{ $anterior->porcentaje() }} %</span>
                                <span class="text-slate-400" aria-hidden="true">→</span>
                            @endif
                            <span class="font-display text-2xl font-semibold {{ $esAlto ? 'text-red-700' : 'text-amber-700' }}">{{ $prediccion->porcentaje() }} %</span>
                        </span>
                        <x-badge-riesgo :nivel="$prediccion->nivel"/>
                    </div>

                    {{-- Acciones --}}
                    <div class="flex gap-2 sm:flex-col">
                        <a href="{{ route('alertas.abrir', $alerta) }}" class="btn-chico justify-center">Ver ficha</a>
                        @if ($nueva && auth()->user()->can('update', $alerta))
                            <form method="POST" action="{{ route('alertas.vista', $alerta) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-chico w-full justify-center">Marcar vista</button>
                            </form>
                        @endif
                    </div>
                </li>
            @empty

                <li class="flex flex-col items-center gap-2 rounded-xl border border-dashed border-slate-300 py-12 text-center">
                    <svg class="text-slate-400" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21a2 2 0 0 0 4 0"/></svg>
                    <span class="font-semibold">{{ $estado === 'nuevas' ? 'Estás al día' : 'Sin alertas' }}</span>
                    <span class="text-sm text-slate-600">{{ $estado === 'nuevas' ? 'No hay alertas nuevas por revisar.' : 'No hay alertas con estos filtros.' }}</span>
                </li>
            @endforelse
        </ul>

        {{ $alertas->links() }}
    </section>
@endsection
