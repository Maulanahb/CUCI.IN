<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="{{ $robots ?? 'noindex, follow' }}">
        @isset($description)
            <meta name="description" content="{{ $description }}">
        @endisset
        @isset($canonical)
            <link rel="canonical" href="{{ $canonical }}">
        @endisset

        @php
            $brandName = config('app.name', 'CUCI.IN');
            if ($brandName === 'Laravel' || blank($brandName)) {
                $brandName = 'CUCI.IN';
            }
        @endphp
        <title>{{ isset($title) ? $title.' — ' : '' }}{{ $brandName }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('logo.svg') }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <meta name="theme-color" content="#0e7490">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
        @stack('head')
    </head>
    <body class="relative flex min-h-dvh flex-col justify-between bg-slate-50 px-4 pt-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] font-sans text-slate-800 antialiased selection:bg-brand-500 selection:text-white sm:py-10">

        {{-- Top Navigation: Kembali ke Beranda & Lacak Nota --}}
        <header class="mx-auto mb-5 flex w-full {{ $maxWidth ?? 'max-w-md' }} flex-wrap items-center justify-between gap-2">
            @if ($showHomeLink ?? true)
                <a
                    href="{{ route('home') }}"
                    class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1.5 rounded-full border border-slate-200/80 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition hover:border-brand-300 hover:bg-white hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                >
                    <x-lucide-arrow-left class="size-3.5" aria-hidden="true" />
                    <span>Kembali ke Beranda</span>
                </a>
            @endif

            <a
                href="{{ route('transactions.lookup') }}"
                class="ml-auto inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1.5 rounded-full px-3 py-2 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
                <x-lucide-search class="size-3.5" aria-hidden="true" />
                <span>Lacak Nota</span>
            </a>
        </header>

        {{-- Main Container Content --}}
        <main class="mx-auto w-full {{ $maxWidth ?? 'max-w-md' }}">
            {{ $slot }}
        </main>

        {{-- Footer --}}
        <footer class="mt-8 text-center text-xs text-slate-500">
            <p>&copy; {{ date('Y') }} CUCI.IN &middot; Sistem Manajemen Operasional Laundry</p>
        </footer>

        <x-ui.toast />
        <x-ui.tooltip />
        @livewireScripts
    </body>
</html>
