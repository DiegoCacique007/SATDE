{{--
    Campo de formulario con etiqueta, ayuda y error.
    Sin contenido usa un <input>; con contenido (slot) muestra lo que se le pase, por ejemplo un <select>.
--}}
@props(['nombre', 'etiqueta', 'tipo' => 'text', 'ayuda' => null, 'requerido' => false])

<label class="flex flex-col gap-1.5 text-sm font-medium">
    <span>{{ $etiqueta }}@if ($requerido) <span class="text-red-700" aria-hidden="true">*</span>@endif</span>

    @if ($slot->isEmpty())
        <input type="{{ $tipo }}" name="{{ $nombre }}" value="{{ old($nombre) }}" @if ($requerido) required @endif
               {{ $attributes->merge(['class' => 'campo']) }}>
    @else
        {{ $slot }}
    @endif

    @if ($ayuda)
        <span class="text-xs font-normal text-slate-600">{{ $ayuda }}</span>
    @endif
    @error($nombre)
        <span data-error class="text-xs font-normal text-red-700">{{ $message }}</span>
    @enderror
</label>
