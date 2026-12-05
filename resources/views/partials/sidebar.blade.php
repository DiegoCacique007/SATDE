@php
    $user = auth()->user();
    $grupos = [
        'Tutoría' => [
            ['Mis alumnos', 'alumnos.index', 'alumnos.*', ['tutor', 'coordinador', 'admin']],
            ['Alertas', 'alertas.index', 'alertas.*', ['tutor', 'coordinador', 'admin']],
            ['Registrar intervención', 'intervenciones.create', 'intervenciones.*', ['tutor', 'coordinador', 'admin']],
        ],
        'Coordinación' => [
            ['Panel general', 'dashboard', 'dashboard', ['coordinador', 'admin']],
            ['Panel de equidad', 'equidad.index', 'equidad.*', ['coordinador', 'admin']],
        ],
        'Administración' => [
            ['Alumnos', 'admin.alumnos.index', 'admin.alumnos.*', ['admin']],
            ['Usuarios y roles', 'admin.usuarios.index', 'admin.usuarios.*', ['admin']],
            ['Carreras', 'admin.carreras.index', 'admin.carreras.*', ['admin']],
            ['Periodos y cortes', 'admin.periodos.index', 'admin.periodos.*', ['admin']],
            ['Carga de datos', 'admin.carga.index', 'admin.carga.*', ['admin']],
            ['Modelo de IA', 'admin.modelo.index', 'admin.modelo.*', ['admin']],
        ],
    ];
@endphp

<nav aria-label="Menú principal" class="flex min-h-full flex-col gap-6 px-4 py-6 text-slate-300">

    {{-- Logo (deja espacio a la derecha para la ✕ en celular) --}}
    <a href="{{ route('inicio') }}" class="flex items-center gap-2.5 pr-12 text-white lg:pr-0">
        <img src="{{ asset('images/Satde-logo.png') }}" alt="" class="h-9 w-9 flex-none rounded-lg ring-1 ring-white/10">
        <span class="flex flex-col">
            <span class="font-display text-lg font-semibold leading-tight">SATDE</span>
            <span class="text-xs text-slate-400">Alerta temprana</span>
        </span>

    </a>

    @foreach ($grupos as $titulo => $items)
        @php $visibles = array_filter($items, fn ($i) => $user->tieneRol(...$i[3])); @endphp
        @if (count($visibles))
            <div class="flex flex-col gap-0.5">
                <span class="px-3 pb-1.5 text-[11px] uppercase tracking-wider text-slate-400">{{ $titulo }}</span>
                @foreach ($visibles as [$etiqueta, $ruta, $patron])
                    @php $activo = request()->routeIs($patron); @endphp
                    <a href="{{ route($ruta) }}" @if ($activo) aria-current="page" @endif
                        @class([
                            'flex min-h-11 items-center rounded-lg px-3 text-sm lg:min-h-10',
                            'bg-slate-800 font-semibold text-white' => $activo,
                            'hover:bg-slate-800/60 hover:text-white' => ! $activo,
                        ])>{{ $etiqueta }}</a>
                @endforeach
            </div>
        @endif
    @endforeach

    {{-- Usuario y cerrar sesión --}}
    <div class="mt-auto flex flex-col gap-2 border-t border-slate-800 pt-4">
        <div class="flex items-center gap-2.5 px-3">
            <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-slate-700 text-xs font-semibold text-white">{{ $user->iniciales() }}</span>
            <span class="flex min-w-0 flex-col">
                <span class="truncate text-sm text-white" title="{{ $user->name }}">{{ $user->name }}</span>
                <span class="truncate text-xs text-slate-400">{{ $user->nombreRol() }}{{ $user->carrera ? ' · '.$user->carrera->clave : '' }}</span>
            </span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex min-h-11 w-full items-center rounded-lg px-3 text-left text-sm hover:bg-slate-800/60 hover:text-white lg:min-h-10">Cerrar sesión</button>

        </form>
    </div>
</nav>
