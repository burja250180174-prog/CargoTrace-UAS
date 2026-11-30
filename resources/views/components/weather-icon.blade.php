@props([
    'type' => 'variable',
    'isDay' => true,
    'class' => 'h-14 w-14 shrink-0',
])

@php
    $night = ! $isDay;
@endphp

@switch($type)
    @case('clear')
        @if ($night)
            <svg viewBox="0 0 64 64" fill="none" class="{{ $class }}" aria-label="Cerah (Malam)">
                <path d="M40.5 14.5A18 18 0 1 0 51 42.2 14.5 14.5 0 0 1 40.5 14.5Z" fill="#FCD34D" stroke="#F59E0B" stroke-width="2.5" stroke-linejoin="round"/>
                <circle cx="47" cy="18" r="2" fill="#FEF08A"/>
                <circle cx="52" cy="27" r="1.5" fill="#FEF08A"/>
            </svg>
        @else
            <svg viewBox="0 0 64 64" fill="none" class="{{ $class }}" aria-label="Cerah (Siang)">
                <circle cx="32" cy="32" r="12" fill="#FBBF24" stroke="#F59E0B" stroke-width="2.5"/>
                <path d="M32 8v6M32 50v6M8 32h6M50 32h6M15.1 15.1l4.2 4.2M44.7 44.7l4.2 4.2M48.9 15.1l-4.2 4.2M19.3 44.7l-4.2 4.2" stroke="#FBBF24" stroke-width="3" stroke-linecap="round"/>
            </svg>
        @endif
        @break

    @case('mostly_clear')
    @case('partly_cloudy')
        <svg viewBox="0 0 64 64" fill="none" class="{{ $class }}" aria-label="Cerah berawan">
            @if ($night)
                <path d="M26 14a11 11 0 1 0 10.2 15A9.2 9.2 0 0 1 26 14Z" fill="#FCD34D"/>
            @else
                <circle cx="24" cy="24" r="9" fill="#FBBF24"/>
                <path d="M24 10v3M24 35v3M10 24h3M35 24h3M14.1 14.1l2.1 2.1M31.8 31.8l2.1 2.1M33.9 14.1l-2.1 2.1M16.2 31.8l-2.1 2.1" stroke="#FBBF24" stroke-width="2.5" stroke-linecap="round"/>
            @endif
            <path d="M22 47h24a8 8 0 0 0 1.4-15.9 11 11 0 0 0-21.2-2.2A9 9 0 0 0 22 47Z" fill="#E2E8F0" stroke="#94A3B8" stroke-width="2" stroke-linejoin="round"/>
        </svg>
        @break

    @case('cloudy')
        <svg viewBox="0 0 64 64" fill="none" class="{{ $class }}" aria-label="Berawan">
            <path d="M18 46h28a9 9 0 0 0 1.6-17.8 12.5 12.5 0 0 0-24.1-2.5A10 10 0 0 0 18 46Z" fill="#CBD5E1" stroke="#94A3B8" stroke-width="2.5" stroke-linejoin="round"/>
        </svg>
        @break

    @case('fog')
        <svg viewBox="0 0 64 64" fill="none" class="{{ $class }}" aria-label="Berkabut">
            <path d="M18 33h26a7 7 0 0 0 1.2-13.9A9.5 9.5 0 0 0 26.8 17a7.8 7.8 0 0 0-8.8 16Z" fill="#CBD5E1"/>
            <path d="M14 40h36M18 47h28M22 54h20" stroke="#94A3B8" stroke-width="3" stroke-linecap="round"/>
        </svg>
        @break

    @case('drizzle')
        <svg viewBox="0 0 64 64" fill="none" class="{{ $class }}" aria-label="Gerimis">
            <path d="M18 37h27a8 8 0 0 0 1.4-15.9A11 11 0 0 0 25.1 19a9 9 0 0 0-7.1 18Z" fill="#CBD5E1"/>
            <path d="M23 44l-2 5M33 44l-2 5M43 44l-2 5" stroke="#38BDF8" stroke-width="2.8" stroke-linecap="round"/>
        </svg>
        @break

    @case('rain')
    @case('showers')
        <svg viewBox="0 0 64 64" fill="none" class="{{ $class }}" aria-label="Hujan">
            <path d="M17 36h29a8 8 0 0 0 1.5-15.9A11.5 11.5 0 0 0 25.4 18a9 9 0 0 0-8.4 18Z" fill="#94A3B8"/>
            <path d="M22 42l-3 9M32 42l-3 9M42 42l-3 9" stroke="#38BDF8" stroke-width="3" stroke-linecap="round"/>
            <path d="M27 49l-1.5 4.5M37 49l-1.5 4.5" stroke="#0EA5E9" stroke-width="2.5" stroke-linecap="round"/>
        </svg>
        @break

    @case('snow')
        <svg viewBox="0 0 64 64" fill="none" class="{{ $class }}" aria-label="Salju">
            <path d="M18 36h28a8 8 0 0 0 1.4-15.9A11 11 0 0 0 26.1 18a9 9 0 0 0-8.1 18Z" fill="#E2E8F0"/>
            <circle cx="23" cy="45" r="2.2" fill="#BAE6FD"/>
            <circle cx="32" cy="49" r="2.2" fill="#BAE6FD"/>
            <circle cx="41" cy="45" r="2.2" fill="#BAE6FD"/>
            <circle cx="27" cy="53" r="1.8" fill="#E0F2FE"/>
        </svg>
        @break

    @case('thunderstorm')
        <svg viewBox="0 0 64 64" fill="none" class="{{ $class }}" aria-label="Badai petir">
            <path d="M17 35h29a8 8 0 0 0 1.5-15.9A11.5 11.5 0 0 0 25.4 17a9 9 0 0 0-8.4 18Z" fill="#64748B"/>
            <path d="M34 36l-6 10h6l-4 10 11-13h-6l4-7h-5Z" fill="#FACC15" stroke="#EAB308" stroke-width="1.5" stroke-linejoin="round"/>
        </svg>
        @break

    @default
        <svg viewBox="0 0 64 64" fill="none" class="{{ $class }}" aria-label="Cuaca">
            <circle cx="24" cy="24" r="8" fill="#FBBF24"/>
            <path d="M20 46h25a8 8 0 0 0 1.4-15.9 10.5 10.5 0 0 0-20.3-2A8.5 8.5 0 0 0 20 46Z" fill="#CBD5E1"/>
        </svg>
@endswitch
