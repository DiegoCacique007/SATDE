<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Inicio') · SATDE</title>
    <link rel="icon" href="{{ asset('images/Satde-logo.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-fondo font-sans text-slate-900 antialiased">
@php
    $corteActual = \App\Models\Corte::actual();
    $alertasNuevas = auth()->user()->alertas()->whereNull('vista_en')->count();
@endphp
<div class="min-h-screen lg:flex">

    {{-- ===================== MENÚ LATERAL ===================== --}}
    {{-- Celular: cajón oculto que se abre con ☰ · Laptop: fijo a la izquierda --}}
    <aside id="sidebar" aria-label="Menú principal"
           class="fixed inset-y-0 left-0 z-40 w-[264px] -translate-x-full overflow-y-auto bg-[#0E1C45] shadow-2xl transition-transform duration-200 ease-out
                  lg:sticky lg:top-0 lg:h-screen lg:w-[232px] lg:flex-none lg:translate-x-0 lg:shadow-none">
        <button type="button" id="cerrar-menu" aria-label="Cerrar menú"
                class="absolute right-3 top-3 z-10 flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 hover:bg-white/10 hover:text-white lg:hidden">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
        @include('partials.sidebar')
    </aside>

    {{-- Fondo oscuro detrás del menú en celular --}}
    <div id="sidebar-fondo" class="fixed inset-0 z-30 hidden bg-slate-900/50 backdrop-blur-[2px] lg:hidden"></div>


    {{-- ===================== CONTENIDO ===================== --}}
    <main class="flex min-w-0 flex-1 flex-col gap-5 px-4 py-4 sm:px-6 sm:py-6 lg:px-8 lg:py-7">

        {{-- Barra superior solo en celular y tablet --}}
        <div class="-mx-4 -mt-4 mb-1 flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3 sm:-mx-6 sm:-mt-6 sm:px-6 lg:hidden">
            <button type="button" id="abrir-menu" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false"
                    class="flex h-10 w-10 items-center justify-center rounded-lg text-slate-700 hover:bg-slate-100">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <a href="{{ route('inicio') }}" class="flex items-center gap-2">
                <img src="{{ asset('images/Satde-logo.png') }}" alt="" class="h-8 w-8 rounded-lg">
                <span class="font-display text-base font-semibold text-[#0E1C45]">SATDE</span>
            </a>
            <a href="{{ route('alertas.index') }}" aria-label="Alertas, {{ $alertasNuevas }} nuevas"
               class="relative flex h-10 w-10 items-center justify-center rounded-lg text-slate-700 hover:bg-slate-100">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21a2 2 0 0 0 4 0"/></svg>
                @if ($alertasNuevas)
                    <span class="absolute right-0.5 top-0.5 rounded-full bg-orange-700 px-1.5 text-[11px] font-semibold text-white">{{ $alertasNuevas }}</span>
                @endif
            </a>
        </div>

        {{-- Encabezado de la vista --}}
        <header class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between">
            <div class="min-w-0">
                <p class="mb-1 text-sm text-slate-600">@yield('seccion')</p>
                <h1 class="font-display text-2xl font-semibold sm:text-3xl">@yield('titulo')</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @yield('acciones')
                @if ($corteActual)

                    <span class="rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm">{{ $corteActual->etiqueta() }}</span>
                @endif
                {{-- La campana aquí solo en laptop (en celular está en la barra superior) --}}
                <a href="{{ route('alertas.index') }}" aria-label="Alertas, {{ $alertasNuevas }} nuevas"
                   class="relative hidden h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-900 hover:bg-slate-50 lg:flex">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21a2 2 0 0 0 4 0"/></svg>
                    @if ($alertasNuevas)
                        <span class="absolute -right-1.5 -top-1.5 rounded-full bg-orange-700 px-1.5 text-[11px] font-semibold text-white">{{ $alertasNuevas }}</span>
                    @endif
                </a>
            </div>
        </header>

        @if (session('ok'))
            <div role="status" class="rounded-xl border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-900">{{ session('ok') }}</div>
        @endif
        @if (session('error'))
            <div role="alert" class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900">{{ session('error') }}</div>
        @endif

        @yield('contenido')
    </main>
</div>
</body>
</html>
