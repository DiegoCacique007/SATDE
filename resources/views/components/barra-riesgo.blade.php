@props(['probabilidad' => null])

@php
    $pct = $probabilidad !== null ? (int) round($probabilidad * 100) : null;
    $color = match (true) {
        $pct === null => 'bg-slate-300',
        $pct >= 70 => 'bg-orange-700',
        $pct >= 40 => 'bg-amber-600',
        default => 'bg-green-600',
    };
@endphp

<div class="flex items-center gap-2.5">
    <div class="h-2 w-28 rounded bg-slate-100">
        <div class="h-2 rounded {{ $color }}" style="width: {{ $pct ?? 0 }}%"></div>
    </div>
    <span class="font-semibold tabular-nums">{{ $pct !== null ? $pct.' %' : '—' }}</span>
</div>
