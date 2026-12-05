@props(['nivel' => null])

@php
    $estilos = [
        'alto' => ['bg-red-100 text-red-800', 'Alto'],
        'medio' => ['bg-amber-100 text-amber-800', 'Medio'],
        'bajo' => ['bg-green-100 text-green-800', 'Bajo'],
    ];
    [$clase, $texto] = $estilos[$nivel] ?? ['bg-slate-100 text-slate-700', 'Sin predicción'];
@endphp

<span {{ $attributes->class(['inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold', $clase]) }}>{{ $slot->isEmpty() ? $texto : $slot }}</span>
