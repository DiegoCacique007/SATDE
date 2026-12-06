@php
    $user = auth()->user();
    $contadorAlertas = $alertasNuevas ?? 0;

    $grupos = [
        'Tutoría' => [
            ['texto' => 'Mis alumnos', 'ruta' => 'alumnos.index', 'patron' => 'alumnos.*', 'roles' => ['tutor', 'coordinador', 'admin'], 'icono' => 'alumnos'],
            ['texto' => 'Alertas', 'ruta' => 'alertas.index', 'patron' => 'alertas.*', 'roles' => ['tutor', 'coordinador', 'admin'], 'icono' => 'alertas', 'contador' => $contadorAlertas],
            ['texto' => 'Intervenciones', 'ruta' => 'intervenciones.index', 'patron' => 'intervenciones.*', 'roles' => ['tutor', 'coordinador', 'admin'], 'icono' => 'intervencion'],
        ],
        'Coordinación' => [
            ['texto' => 'Panel general', 'ruta' => 'dashboard', 'patron' => 'dashboard', 'roles' => ['coordinador', 'admin'], 'icono' => 'panel'],
            ['texto' => 'Panel de equidad', 'ruta' => 'equidad.index', 'patron' => 'equidad.*', 'roles' => ['coordinador', 'admin'], 'icono' => 'equidad'],
        ],
        'Administración' => [
            ['texto' => 'Alumnos', 'ruta' => 'admin.alumnos.index', 'patron' => 'admin.alumnos.*', 'roles' => ['admin'], 'icono' => 'birrete'],
            ['texto' => 'Usuarios y roles', 'ruta' => 'admin.usuarios.index', 'patron' => 'admin.usuarios.*', 'roles' => ['admin'], 'icono' => 'usuarios'],
            ['texto' => 'Carreras', 'ruta' => 'admin.carreras.index', 'patron' => 'admin.carreras.*', 'roles' => ['admin'], 'icono' => 'carreras'],
            ['texto' => 'Periodos y cortes', 'ruta' => 'admin.periodos.index', 'patron' => 'admin.periodos.*', 'roles' => ['admin'], 'icono' => 'calendario'],
            ['texto' => 'Carga de datos', 'ruta' => 'admin.carga.index', 'patron' => 'admin.carga.*', 'roles' => ['admin'], 'icono' => 'carga'],
            ['texto' => 'Modelo de IA', 'ruta' => 'admin.modelo.index', 'patron' => 'admin.modelo.*', 'roles' => ['admin'], 'icono' => 'modelo'],
        ],
    ];

    // Íconos (trazos SVG de 24×24)
    $iconos = [
        'alumnos'      => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'alertas'      => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21a2 2 0 0 0 4 0"/>',
        'intervencion' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11v6M9 14h6"/>',
        'panel'        => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'equidad'      => '<path d="M12 3v18M7 21h10M5 7h14"/><path d="m5 7-3 7a3 3 0 0 0 6 0L5 7ZM19 7l-3 7a3 3 0 0 0 6 0l-3-7Z"/>',
        'birrete'      => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
        'usuarios'     => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><circle cx="12" cy="10" r="2.5"/><path d="M8 16a4 4 0 0 1 8 0"/>',
        'carreras'     => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5v14Z"/><path d="M4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5"/>',
        'calendario'   => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'carga'        => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5M12 3v12"/>',
        'modelo'       => '<rect x="5" y="5" width="14" height="14" rx="2"/><rect x="9" y="9" width="6" height="6" rx="1"/><path d="M9 2v3M15 2v3M9 19v3M15 19v3M2 9h3M2 15h3M19 9h3M19 15h3"/>',
    ];
@endphp

<nav aria-label="Menú principal" class="relative isolate flex min-h-full flex-col gap-7 px-4 py-6 text-[#C9D3EA]">

    {{-- Luz de fondo con los colores del logo --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
        <div class="absolute -left-20 -top-24 h-64 w-64 rounded-full bg-[#2B4ACB]/40 blur-3xl"></div>
        <div class="absolute -bottom-24 -right-16 h-56 w-56 rounded-full bg-[#F97316]/15 blur-3xl"></div>
    </div>

    {{-- Logo (deja espacio a la derecha para la ✕ en celular) --}}
    <div class="flex flex-col gap-4 pr-12 lg:pr-0">
        <a href="{{ route('inicio') }}" class="flex items-center gap-3 rounded-xl text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-[#9DB4FF]">
            <img src="{{ asset('images/Satde-logo.png') }}" alt="" class="h-10 w-10 flex-none rounded-xl ring-1 ring-white/15">
            <span class="flex flex-col">
                <span class="font-display text-lg font-semibold leading-tight tracking-wide">SATDE</span>
                <span class="text-xs text-[#9DB4FF]">Del riesgo a la acción</span>
            </span>
        </a>

        @isset($corteActual)
            @if ($corteActual)
                <span class="inline-flex w-fit items-center gap-2 rounded-full bg-white/5 px-3 py-1 text-xs text-[#C9D3EA] ring-1 ring-white/10">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                    </span>
                    {{ $corteActual->etiqueta() }}
                </span>
            @endif
        @endisset
    </div>

    {{-- Grupos del menú --}}
    @foreach ($grupos as $titulo => $items)
        @php $visibles = array_filter($items, fn ($i) => $user->tieneRol(...$i['roles'])); @endphp
        @if (count($visibles))
            <div class="flex flex-col gap-1">
                <span class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-[0.14em] text-[#9DB4FF]/70">{{ $titulo }}</span>

                @foreach ($visibles as $item)
                    @php $activo = request()->routeIs($item['patron']); @endphp
                    <a href="{{ route($item['ruta']) }}" @if ($activo) aria-current="page" @endif
                        @class([
                            'group relative flex min-h-11 items-center gap-3 rounded-xl px-3 text-sm transition lg:min-h-10',
                            'focus:outline-none focus-visible:ring-2 focus-visible:ring-[#9DB4FF]',
                            'bg-white/10 font-semibold text-white shadow-[inset_0_0_0_1px_rgba(255,255,255,0.08)]' => $activo,
                            'hover:bg-white/5 hover:text-white' => ! $activo,
                        ])>

                        {{-- Barra naranja de la opción activa --}}
                        @if ($activo)
                            <span aria-hidden="true" class="absolute -left-4 top-1/2 h-6 w-1 -translate-y-1/2 rounded-r-full bg-[#F97316]"></span>
                        @endif

                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                            @class([
                                'flex-none transition',
                                'text-[#9DB4FF]' => $activo,
                                'text-[#8A9BC4] group-hover:text-[#9DB4FF]' => ! $activo,
                            ])>{!! $iconos[$item['icono']] !!}</svg>

                        <span class="truncate">{{ $item['texto'] }}</span>

                        @if (! empty($item['contador']))
                            <span class="ml-auto rounded-full bg-[#F97316] px-2 py-0.5 text-[11px] font-semibold leading-none text-white">
                                {{ $item['contador'] > 99 ? '99+' : $item['contador'] }}
                                <span class="sr-only">nuevas</span>
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    @endforeach

    {{-- Tarjeta del usuario --}}
    <div class="mt-auto flex items-center gap-3 rounded-2xl bg-white/5 p-3 ring-1 ring-white/10">
        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-gradient-to-br from-[#2B4ACB] to-[#9DB4FF] text-sm font-semibold text-white">
            {{ $user->iniciales() }}
        </span>
        <span class="flex min-w-0 flex-1 flex-col">
            <span class="truncate text-sm font-medium text-white" title="{{ $user->name }}">{{ $user->name }}</span>
            <span class="truncate text-xs text-[#9DB4FF]">{{ $user->nombreRol() }}{{ $user->carrera ? ' · '.$user->carrera->clave : '' }}</span>
        </span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" aria-label="Cerrar sesión" title="Cerrar sesión"
                    class="flex h-9 w-9 items-center justify-center rounded-lg text-[#8A9BC4] transition hover:bg-[#F97316]/15 hover:text-[#F97316] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#9DB4FF]">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></svg>
            </button>
        </form>
    </div>
</nav>
