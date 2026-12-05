<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · SATDE</title>
    <link rel="icon" href="{{ asset('images/Satde-logo.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Instrument+Serif:ital@0;1&family=Space+Grotesk:wght@500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media (prefers-reduced-motion: no-preference) {
            /* El camino se dibuja del riesgo a la meta */
            .ruta-trazo { stroke-dasharray: 1; stroke-dashoffset: 1; animation: trazar 1.8s 0.3s ease-out forwards; }
            .ruta-aparece { opacity: 0; animation: aparecer 0.5s ease-out forwards; }
            .paso-1 { animation-delay: 0.2s; }
            .paso-2 { animation-delay: 0.9s; }
            .paso-3 { animation-delay: 1.4s; }
            .paso-4 { animation-delay: 2s; }
            .paso-5 { animation-delay: 2.4s; }
            /* Línea punteada que "fluye" hacia la tarjeta */
            .flujo { animation: fluir 1.2s linear infinite; }
            /* La tarjeta entra suave */
            .tarjeta-entra { opacity: 0; transform: translateY(16px); animation: subir 0.7s 0.15s cubic-bezier(.2,.7,.2,1) forwards; }

            @keyframes trazar { to { stroke-dashoffset: 0; } }
            @keyframes aparecer { to { opacity: 1; } }
            @keyframes fluir { to { stroke-dashoffset: -32; } }
            @keyframes subir { to { opacity: 1; transform: none; } }
        }
    </style>
</head>
<body class="min-h-screen bg-[#0B1534] font-sans text-slate-900 antialiased">

<div class="relative isolate flex min-h-screen items-center overflow-hidden"
     style="background-color: #0B1534;
            background-image:
                radial-gradient(at 0% 0%, rgba(43, 74, 203, 0.45) 0px, transparent 45%),
                radial-gradient(at 10% 100%, rgba(249, 115, 22, 0.28) 0px, transparent 40%),
                radial-gradient(at 100% 20%, rgba(157, 180, 255, 0.18) 0px, transparent 40%),
                radial-gradient(at 85% 100%, rgba(43, 74, 203, 0.35) 0px, transparent 45%);">

    {{-- Grano y anillos decorativos --}}
    <div aria-hidden="true" class="textura-grano pointer-events-none absolute inset-0 -z-10 opacity-[0.10] mix-blend-overlay"></div>
    <svg aria-hidden="true" class="pointer-events-none absolute -right-40 -top-40 -z-10 h-[520px] w-[520px] text-white/[0.06]" viewBox="0 0 520 520" fill="none" stroke="currentColor">
        <circle cx="260" cy="260" r="258"/><circle cx="260" cy="260" r="200"/><circle cx="260" cy="260" r="142"/>
    </svg>
    <svg aria-hidden="true" class="pointer-events-none absolute -bottom-52 -left-52 -z-10 h-[560px] w-[560px] text-[#F97316]/[0.10]" viewBox="0 0 560 560" fill="none" stroke="currentColor">
        <circle cx="280" cy="280" r="278"/><circle cx="280" cy="280" r="210"/>
    </svg>

    {{-- ===================== ESCENA ===================== --}}
    <div class="mx-auto grid w-full max-w-7xl items-center gap-6 px-5 py-10 sm:px-10 lg:grid-cols-[1.3fr_1fr] lg:gap-0">

        {{-- Mensaje y camino (solo pantallas grandes) --}}
        <div class="hidden lg:block">
            <h2 class="text-6xl leading-[0.95] text-white xl:text-7xl" style="font-family: 'Instrument Serif', serif;">
                Bienvenido<br><em class="text-[#C9D6FF]">de vuelta.</em>
            </h2>
            <p class="mt-4 max-w-md text-[15px] leading-relaxed text-slate-300">
                Del riesgo a la acción: así acompaña SATDE a cada alumno.
            </p>

            <svg viewBox="0 0 760 600" class="-mt-2 h-auto w-full max-w-[680px]" role="img"
                 aria-label="Ruta de SATDE: alerta temprana, entiende el porqué, simula escenarios, actúa con un plan">
                {{-- Sombra del camino --}}
                <path d="M256 500 H448 A88 88 0 0 0 448 324 H352 A88 88 0 0 1 352 148 H500" fill="none" stroke="#fff" stroke-opacity=".08" stroke-width="56" stroke-linecap="round" stroke-linejoin="round"/>
                {{-- Camino --}}
                <path class="ruta-trazo" pathLength="1" d="M256 500 H448 A88 88 0 0 0 448 324 H352 A88 88 0 0 1 352 148 H500" fill="none" stroke="#fff" stroke-width="22" stroke-linecap="round" stroke-linejoin="round"/>
                {{-- Meta: flecha azul --}}
                <path class="ruta-aparece paso-4" d="M488 104 L546 148 L488 192" fill="none" stroke="#9DB4FF" stroke-width="22" stroke-linecap="round" stroke-linejoin="round"/>
                {{-- Continúa hacia la tarjeta --}}
                <g class="ruta-aparece paso-5">
                    <path class="flujo" d="M576 148 H760" fill="none" stroke="#9DB4FF" stroke-opacity=".7" stroke-width="4" stroke-linecap="round" stroke-dasharray="6 10"/>
                </g>
                {{-- Inicio: punto naranja --}}
                <g class="ruta-aparece paso-1">
                    <circle cx="256" cy="500" r="32" fill="#F97316" fill-opacity=".25"/>
                    <circle cx="256" cy="500" r="20" fill="#F97316"/>
                </g>

                {{-- Palabras clave --}}
                <g font-family="Inter, sans-serif" font-size="15" font-weight="500" text-anchor="middle">
                    <g class="ruta-aparece paso-1" transform="translate(176,544)">
                        <rect width="160" height="44" rx="22" fill="#F97316" fill-opacity=".16" stroke="#F97316" stroke-opacity=".55"/>
                        <text x="80" y="27" fill="#FFE4D1">Alerta temprana</text>
                    </g>
                    <g class="ruta-aparece paso-2" transform="translate(562,390)">
                        <rect width="180" height="44" rx="22" fill="#fff" fill-opacity=".07" stroke="#fff" stroke-opacity=".22"/>
                        <text x="90" y="27" fill="#fff">Entiende el porqué</text>
                    </g>
                    <g class="ruta-aparece paso-3" transform="translate(50,214)">
                        <rect width="176" height="44" rx="22" fill="#fff" fill-opacity=".07" stroke="#fff" stroke-opacity=".22"/>
                        <text x="88" y="27" fill="#fff">Simula escenarios</text>
                    </g>
                    <g class="ruta-aparece paso-4" transform="translate(460,40)">
                        <rect width="176" height="44" rx="22" fill="#9DB4FF" fill-opacity=".16" stroke="#9DB4FF" stroke-opacity=".55"/>
                        <text x="88" y="27" fill="#E3EAFF">Actúa con un plan</text>
                    </g>
                </g>
            </svg>
        </div>

        {{-- ===================== TARJETA DEL LOGIN ===================== --}}
        <div class="relative flex justify-center lg:justify-end">
            {{-- Halo de luz detrás de la tarjeta --}}
            <div aria-hidden="true" class="pointer-events-none absolute left-1/2 top-1/2 -z-10 h-[420px] w-[420px] -translate-x-1/2 -translate-y-1/2 rounded-full bg-[radial-gradient(circle,rgba(249,115,22,0.28),rgba(43,74,203,0.25)_45%,transparent_70%)] blur-2xl lg:left-auto lg:right-[-40px] lg:translate-x-0"></div>

            <div class="tarjeta-entra w-full max-w-[410px] rounded-3xl bg-white p-7 shadow-[0_40px_90px_-30px_rgba(0,0,0,0.6)] ring-1 ring-white/20 sm:p-9">

                {{-- Encabezado de la tarjeta --}}
                <div class="flex flex-col items-center text-center">
                    <img src="{{ asset('images/Satde-logo.png') }}" alt="SATDE" class="h-16 w-16 rounded-2xl shadow-lg shadow-[#0E1C45]/25">
                    <h1 class="mt-5 font-display text-2xl font-semibold text-[#0E1C45]">Inicia sesión</h1>
                    <p class="mt-1.5 text-sm text-slate-500">Bienvenido a <b class="font-semibold text-slate-700">SATDE</b>. Usa tu cuenta institucional.</p>
                </div>

                <form method="POST" action="{{ route('login.store') }}" id="form-login" class="mt-7 flex flex-col gap-5" novalidate>
                    @csrf

                    {{-- Correo --}}
                    <div class="flex flex-col gap-1.5">
                        <label for="email" class="text-sm font-medium text-slate-700">Correo institucional</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                                   placeholder="nombre@tesvb.edu.mx" @error('email') aria-invalid="true" aria-describedby="error-email" @enderror
                                @class([
                                    'h-12 w-full rounded-xl border bg-white pl-11 pr-4 text-sm text-slate-900 placeholder:text-slate-400 transition focus:outline-none focus:ring-4',
                                    'border-red-300 focus:border-red-400 focus:ring-red-100' => $errors->has('email'),
                                    'border-slate-200 focus:border-[#2B4ACB] focus:ring-[#2B4ACB]/15' => ! $errors->has('email'),
                                ])>
                        </div>
                        @error('email')
                        <p id="error-email" class="flex items-center gap-1.5 text-xs font-medium text-red-700">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                            {{ $message }}
                        </p>
                        @enderror
                    </div>

                    {{-- Contraseña --}}
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-center justify-between">
                            <label for="password" class="text-sm font-medium text-slate-700">Contraseña</label>
                            <button type="button" id="olvide" aria-expanded="false" aria-controls="ayuda-password"
                                    class="text-xs font-medium text-[#2B4ACB] hover:underline">¿La olvidaste?</button>
                        </div>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                            <input id="password" type="password" name="password" required autocomplete="current-password"
                                   placeholder="Tu contraseña" @error('password') aria-invalid="true" aria-describedby="error-password" @enderror
                                @class([
                                    'h-12 w-full rounded-xl border bg-white pl-11 pr-12 text-sm text-slate-900 placeholder:text-slate-400 transition focus:outline-none focus:ring-4',
                                    'border-red-300 focus:border-red-400 focus:ring-red-100' => $errors->has('password'),
                                    'border-slate-200 focus:border-[#2B4ACB] focus:ring-[#2B4ACB]/15' => ! $errors->has('password'),
                                ])>
                            <button type="button" id="ver-password" aria-label="Mostrar contraseña" aria-pressed="false"
                                    class="absolute right-1.5 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                                <svg id="ojo-abierto" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg id="ojo-cerrado" class="hidden" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                            </button>
                        </div>
                        <p id="aviso-mayus" class="hidden items-center gap-1.5 text-xs font-medium text-amber-700">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3 4 12h4v6h8v-6h4l-8-9Z"/></svg>
                            Bloq Mayús está activado
                        </p>
                        @error('password')
                        <p id="error-password" class="flex items-center gap-1.5 text-xs font-medium text-red-700">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                            {{ $message }}
                        </p>
                        @enderror
                        <div id="ayuda-password" class="hidden rounded-xl bg-[#EEF3FF] p-3.5 text-xs leading-relaxed text-slate-700">
                            <p class="flex items-start gap-2">
                                <svg class="mt-0.5 flex-none text-[#2B4ACB]" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                                Por seguridad, las contraseñas las restablece el <b>administrador del sistema</b>. Escríbele desde tu correo institucional.
                            </p>
                        </div>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                        <input type="checkbox" name="remember" class="h-4 w-4 rounded accent-[#2B4ACB]"> Mantener la sesión iniciada
                    </label>

                    <button type="submit" id="boton-entrar"
                            class="group flex h-12 w-full cursor-pointer items-center justify-center gap-3 rounded-xl bg-[#0E1C45] text-sm font-semibold text-white shadow-lg shadow-[#0E1C45]/25 transition hover:bg-[#2B4ACB] focus:outline-none focus:ring-4 focus:ring-[#2B4ACB]/30 disabled:cursor-wait disabled:opacity-80">
                        <span id="texto-entrar">Iniciar sesión</span>
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#F97316] transition group-hover:translate-x-0.5">
                            <svg id="icono-flecha" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            <svg id="cargando" class="hidden animate-spin" width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".35" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        </span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    const password = document.getElementById('password');
    const verPassword = document.getElementById('ver-password');

    // Mostrar u ocultar la contraseña (cambia el ícono del ojo)
    verPassword.addEventListener('click', () => {
        const visible = password.type === 'text';
        password.type = visible ? 'password' : 'text';
        verPassword.setAttribute('aria-pressed', String(!visible));
        verPassword.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
        document.getElementById('ojo-abierto').classList.toggle('hidden', !visible);
        document.getElementById('ojo-cerrado').classList.toggle('hidden', visible);
        password.focus();
    });

    // Aviso de Bloq Mayús
    const avisoMayus = document.getElementById('aviso-mayus');
    password.addEventListener('keyup', (e) => {
        const activo = e.getModifierState?.('CapsLock');
        avisoMayus.classList.toggle('hidden', !activo);
        avisoMayus.classList.toggle('flex', activo);
    });

    // "¿La olvidaste?" muestra la explicación
    const olvide = document.getElementById('olvide');
    olvide.addEventListener('click', () => {
        const ayuda = document.getElementById('ayuda-password');
        const abierta = !ayuda.classList.toggle('hidden');
        olvide.setAttribute('aria-expanded', String(abierta));
    });

    // Evita doble envío y muestra "Entrando…"
    document.getElementById('form-login').addEventListener('submit', () => {
        document.getElementById('boton-entrar').disabled = true;
        document.getElementById('texto-entrar').textContent = 'Entrando…';
        document.getElementById('icono-flecha').classList.add('hidden');
        document.getElementById('cargando').classList.remove('hidden');
    });
</script>
</body>
</html>
