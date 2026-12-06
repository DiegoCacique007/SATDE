{{--
    Modal con formulario para CREAR y EDITAR en la misma vista.
    Se abre con un botón que tenga data-modal="{{ $id }}" (ver resources/js/app.js).
    En celular aparece desde abajo, ocupa casi toda la pantalla y se puede desplazar;
    los botones Guardar y Cancelar quedan siempre visibles al final.
--}}
@props(['id', 'titulo' => '', 'accion' => '#', 'metodo' => 'POST', 'ancho' => 'max-w-xl', 'textoBoton' => 'Guardar'])

@php
    $reabrir = old('_modal') === $id;
    $accionActual = $reabrir ? old('_accion', $accion) : $accion;
    $metodoActual = $reabrir ? old('_method', $metodo) : $metodo;
    $tituloActual = $reabrir ? old('_titulo', $titulo) : $titulo;
@endphp

<dialog id="{{ $id }}" data-reabrir="{{ $reabrir ? 1 : 0 }}" aria-labelledby="{{ $id }}-titulo"
        class="mx-auto mb-0 mt-auto max-h-[92dvh] w-full {{ $ancho }} overflow-y-auto rounded-t-2xl p-0 shadow-xl backdrop:bg-slate-900/50
               sm:my-auto sm:max-h-[calc(100dvh-3rem)] sm:w-[calc(100%-2rem)] sm:rounded-2xl">
    <form method="POST" action="{{ $accionActual }}" class="flex flex-col gap-5 px-5 pt-5 sm:px-6 sm:pt-6" novalidate>
        @csrf
        <input type="hidden" name="_method" value="{{ $metodoActual }}">
        <input type="hidden" name="_accion" value="{{ $accionActual }}">
        <input type="hidden" name="_modal" value="{{ $id }}">
        <input type="hidden" name="_titulo" value="{{ $tituloActual }}">

        {{-- Barrita de arrastre (solo decorativa, en celular) --}}
        <span class="mx-auto -mt-2 h-1.5 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></span>

        <div class="flex items-center justify-between gap-4">
            <h2 id="{{ $id }}-titulo" data-titulo class="font-display text-lg font-semibold sm:text-xl">{{ $tituloActual }}</h2>
            <button type="button" data-cerrar aria-label="Cerrar" class="flex h-10 w-10 flex-none items-center justify-center rounded-lg text-xl text-slate-500 hover:bg-slate-100">&times;</button>
        </div>


        @if ($reabrir && $errors->any())
            <p data-errores role="alert" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">Revisa los campos marcados en rojo.</p>
        @endif

        {{ $slot }}

        {{-- Botones siempre visibles al final de la ventana --}}
        <div class="sticky bottom-0 -mx-5 flex flex-col-reverse gap-2 border-t border-slate-100 bg-white px-5 py-4 sm:-mx-6 sm:flex-row sm:justify-end sm:px-6">
            <button type="button" data-cerrar class="btn-secundario w-full sm:w-auto">Cancelar</button>
            <button type="submit" class="btn-primario w-full sm:w-auto">{{ $textoBoton }}</button>
        </div>
    </form>
</dialog>
