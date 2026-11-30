<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name', 'CargoTrace') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#0B1220] text-[#F8FAFC] antialiased">
    <div class="flex min-h-screen">
        <x-sidebar />

        <div class="flex min-w-0 flex-1 flex-col">
            <x-navbar
                :page-title="$pageTitle"
                :search-placeholder="$searchPlaceholder"
                :search-value="$searchValue"
            />

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @if (session('status'))
                    <div class="mb-6 flex items-center gap-3 rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-300">
                        <x-icon name="check" class="w-4 h-4 shrink-0 text-green-400" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                        <p class="font-medium text-red-200">Harap periksa beberapa kendala berikut:</p>
                        <ul class="mt-1 list-disc pl-5 text-xs space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Global Live Notification Toast Container --}}
    <div
        id="ct-toast-stack"
        aria-live="polite"
        aria-atomic="false"
        class="pointer-events-none fixed right-4 top-20 z-50 flex w-88 max-w-[calc(100vw-2rem)] flex-col gap-2.5"
    ></div>
</body>
</html>
