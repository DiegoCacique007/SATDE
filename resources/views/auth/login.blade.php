<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · SATDE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-fondo font-sans text-slate-900 antialiased">
<div class="flex min-h-screen flex-wrap">
    <section class="flex flex-[1_1_420px] flex-col justify-between gap-10 bg-slate-900 p-14 text-slate-200">
        <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-acento-600 font-display text-xl font-semibold text-white">S</span>
            <span class="font-display text-2xl font-semibold text-white">SATDE</span>
        </div>
        <div class="flex max-w-lg flex-col gap-5">
            <h1 class="font-display text-5xl font-semibold leading-tight text-white">Del riesgo a la acción.</h1>
            <p class="text-lg leading-relaxed text-slate-300">Sistema de Alerta Temprana de Deserción Estudiantil: detecta qué alumnos podrían abandonar, explica por qué y propone qué hacer.</p>
        </div>
        <p class="text-sm text-slate-400">Tecnológico de Estudios Superiores de Valle de Bravo</p>
    </section>

    <section class="flex flex-[1_1_420px] items-center justify-center px-6 py-12">
        <form method="POST" action="{{ route('login.store') }}" class="flex w-full max-w-sm flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-9">
            @csrf
            <div>
                <h2 class="font-display text-2xl font-semibold">Iniciar sesión</h2>
                <p class="mt-1 text-sm text-slate-600">Usa tu correo institucional.</p>
            </div>


            <label class="flex flex-col gap-1.5 text-sm font-medium">Correo institucional
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="campo text-base">
            </label>

            <label class="flex flex-col gap-1.5 text-sm font-medium">Contraseña
                <input type="password" name="password" required autocomplete="current-password" class="campo text-base">
            </label>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" class="h-4 w-4 accent-acento-600"> Recordarme
            </label>

            @error('email')
            <p role="alert" class="text-sm text-red-700">{{ $message }}</p>
            @enderror

            <button type="submit" class="btn-primario min-h-12">Entrar</button>
        </form>
    </section>
</div>
</body>
</html>
