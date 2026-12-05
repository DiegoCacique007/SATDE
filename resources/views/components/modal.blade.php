{{--
    Modal con formulario para CREAR y EDITAR en la misma vista.
    Se abre con un botón que tenga data-modal="{{ $id }}" (ver resources/js/app.js).
--}}
@props(['id', 'titulo' => '', 'accion' => '#', 'metodo' => 'POST', 'ancho' => 'max-w-xl', 'textoBoton' => 'Guardar'])

@php
    $reabrir = old('_modal') === $id;
    $accionActual = $reabrir ? old('_accion', $accion) : $accion;
    $metodoActual = $reabrir ? old('_method', $metodo) : $metodo;
    $tituloActual = $reabrir ? old('_titulo', $titulo) : $titulo;
@endphp

<dialog id="{{ $id }}" data-reabrir="{{ $reabrir ? 1 : 0 }}" aria-labelledby="{{ $id }}-titulo"
        class="m-auto w-[calc(100%-2rem)] {{ $ancho }} rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
    <form method="POST" action="{{ $accionActual }}" class="flex flex-col gap-5 p-6" novalidate>
        @csrf
        <input type="hidden" name="_method" value="{{ $metodoActual }}">
        <input type="hidden" name="_accion" value="{{ $accionActual }}">
        <input type="hidden" name="_modal" value="{{ $id }}">
        <input type="hidden" name="_titulo" value="{{ $tituloActual }}">

        <div class="flex items-center justify-between gap-4">
            <h2 id="{{ $id }}-titulo" data-titulo class="font-display text-xl font-semibold">{{ $tituloActual }}</h2>
            <button type="button" data-cerrar aria-label="Cerrar" class="flex h-9 w-9 items-center justify-center rounded-lg text-xl text-slate-500 hover:bg-slate-100">&times;</button>
        </div>

        @if ($reabrir && $errors->any())
            <p data-errores role="alert" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">Revisa los campos marcados en rojo.</p>
        @endif

        {{ $slot }}

        <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
            <button type="button" data-cerrar class="btn-secundario">Cancelar</button>
            <button type="submit" class="btn-primario">{{ $textoBoton }}</button>
        </div>
    </form>
</dialog>
