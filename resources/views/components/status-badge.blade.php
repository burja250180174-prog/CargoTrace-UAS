@props([
    'variant' => 'neutral',
    'label' => '',
])

@php
    $styles = match ($variant) {
        'admin', 'danger', 'high', 'open' => 'bg-red-500/10 text-red-400 border-red-500/25',
        'orange', 'investigating', 'medium' => 'bg-orange-500/10 text-orange-400 border-orange-500/25',
        'warning', 'yellow', 'delayed', 'low_delay' => 'bg-amber-500/10 text-amber-300 border-amber-500/25',
        'operator', 'info', 'in_transit' => 'bg-sky-400/10 text-sky-400 border-sky-400/25',
        'customer', 'primary', 'booked', 'early' => 'bg-blue-500/10 text-blue-400 border-blue-500/25',
        'success', 'active', 'delivered', 'resolved', 'low', 'on_time' => 'bg-green-500/10 text-green-400 border-green-500/25',
        default => 'bg-slate-500/10 text-slate-300 border-slate-500/25',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border {$styles}"]) }}>
    {{ $label !== '' ? $label : $slot }}
</span>
