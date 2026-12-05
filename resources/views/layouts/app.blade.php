<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Inicio') · SATDE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-fondo font-sans text-slate-900 antialiased">
@php
    $corteActual = \App\Models\Corte::actual();
    $alertasNuevas = auth()->user()->alertas()->whereNull('vista_en')->count();
@endphp
<div class="flex min-h-screen flex-wrap">
    <div class="flex-[1_1_232px] bg-slate-900">
        @include('partials.sidebar')
    </div>

    <main class="flex min-w-0 flex-[999_1_560px] flex-col gap-5 px-8 py-7">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="mb-1 text-sm text-slate-600">@yield('seccion')</p>
                <h1 class="font-display text-3xl font-semibold">@yield('titulo')</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @yield('acciones')
                @if ($corteActual)
                    <span class="rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm">{{ $corteActual->etiqueta() }}</span>
                @endif
                <a href="{{ route('alertas.index') }}" aria-label="Alertas, {{ $alertasNuevas }} nuevas"
                   class="relative flex h-11 w-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-900 hover:bg-slate-50">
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
