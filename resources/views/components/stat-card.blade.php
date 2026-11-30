@props([
    'title',
    'value',
    'subtitle' => null,
    'icon' => 'package',
    'accent' => 'blue',
])

@php
    $accentStyles = match ($accent) {
        'cyan' => 'bg-sky-400/10 text-sky-400 border-sky-400/20',
        'success' => 'bg-green-500/10 text-green-400 border-green-500/20',
        'warning' => 'bg-amber-500/10 text-amber-400 border-amber-500/20',
        'danger' => 'bg-red-500/10 text-red-400 border-red-500/20',
        default => 'bg-blue-500/10 text-blue-400 border-blue-500/20',
    };
@endphp

<div class="ct-surface-card p-5 transition duration-150 hover:border-sky-400/30">
    <div class="flex items-start justify-between gap-4">
        <div>
            <p class="text-xs font-medium uppercase tracking-wider text-slate-400">{{ $title }}</p>
            <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-50">{{ $value }}</p>
            @if ($subtitle)
                <p class="mt-1 text-xs text-slate-400">{{ $subtitle }}</p>
            @endif
        </div>
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border {{ $accentStyles }}">
            <x-icon :name="$icon" class="w-5 h-5" />
        </div>
    </div>
</div>
