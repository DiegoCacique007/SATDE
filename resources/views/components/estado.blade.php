@props(['activo' => true, 'si' => 'Activo', 'no' => 'Inactivo'])

<span @class([
    'inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold',
    'bg-green-100 text-green-800' => $activo,
    'bg-slate-100 text-slate-600' => ! $activo,
])>{{ $activo ? $si : $no }}</span>
