@php
    $canonicalBase = rtrim((string) config('app.canonical_url', 'https://portal-cuciin.web.id'), '/');
    $lookupCanonical = $canonicalBase.'/lookup';
    $lookupDescription = 'Lacak status cucianmu di CUCI.IN secara real-time. Masukkan nomor nota untuk melihat progres pengerjaan dan estimasi selesai.';
@endphp
@if (auth()->check())
    <x-layouts::app title="Lacak Nota Fisik" robots="index, follow" :canonical="$lookupCanonical" :description="$lookupDescription">
        <div class="space-y-6">
            {{-- Header Halaman --}}
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between print:hidden">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Lacak Nota Fisik</h1>
                    <p class="mt-2 text-sm text-slate-600">
                        Masukkan kode transaksi dari struk fisik atau pindai QR Code untuk mengecek progres cucian secara langsung.
                    </p>
                </div>

                @if (auth()->user()?->role === 'customer')
                    <div class="shrink-0">
                        <x-ui.button :href="route('customer.transactions.index')" variant="secondary" size="md">
                            <x-lucide-receipt class="size-4" aria-hidden="true" />
                            <span>Riwayat Transaksi</span>
                        </x-ui.button>
                    </div>
                @endif
            </div>

            @if (auth()->user()?->role === 'customer' && auth()->user()?->customer === null && auth()->user()?->google_id)
                <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 p-4 sm:flex-row sm:items-center sm:justify-between print:hidden">
                    <div class="flex items-start gap-3">
                        <x-lucide-phone class="mt-0.5 size-5 shrink-0 text-amber-700" aria-hidden="true" />
                        <div>
                            <p class="text-sm font-semibold text-amber-900">Nomor WhatsApp belum dilengkapi</p>
                            <p class="mt-0.5 text-xs text-amber-800">
                                Lengkapi nomor WhatsApp Anda agar riwayat cucian dari kasir outlet dapat terhubung otomatis ke akun Google ini.
                            </p>
                        </div>
                    </div>
                    <x-ui.button :href="route('auth.google.complete-profile')" size="sm" class="shrink-0">
                        Lengkapi Nomor WhatsApp
                    </x-ui.button>
                </div>
            @endif

            @include('lookup._content', ['isAppLayout' => true])
        </div>
    </x-layouts::app>
@else
    <!DOCTYPE html>
    <html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Cek Status Cucian — CUCI.IN</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('logo.svg') }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <meta name="theme-color" content="#0e7490">
        <meta name="description" content="{{ $lookupDescription }}">
        <link rel="canonical" href="{{ $lookupCanonical }}">
        <meta name="robots" content="index, follow">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-slate-50/70 font-sans text-slate-800 antialiased flex flex-col justify-between selection:bg-brand-500 selection:text-white">
        {{-- Header / Navbar Publik --}}
        <header class="border-b border-slate-200/80 bg-white/90 backdrop-blur-md sticky top-0 z-30 print:hidden">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
                <a
                    href="{{ route('home') }}"
                    class="flex items-center gap-2.5 rounded-lg py-2 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600"
                >
                    <x-app-logo class="size-8 drop-shadow-2xs" />
                    <span class="text-lg font-bold tracking-tight text-slate-900">CUCI<span class="text-brand-600">.IN</span></span>
                </a>

                <nav aria-label="Utama" class="flex items-center gap-2 sm:gap-3">
                    <a
                        href="{{ route('home') }}"
                        class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-brand-300 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                    >
                        <x-lucide-arrow-left class="size-3.5" aria-hidden="true" />
                        <span>Beranda</span>
                    </a>
                    <x-ui.button
                        :href="route('login')"
                        variant="secondary"
                        size="sm"
                        class="min-h-9 pointer-coarse:min-h-11 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                    >
                        <x-lucide-log-in class="size-3.5 text-slate-500" aria-hidden="true" />
                        <span>Masuk</span>
                    </x-ui.button>
                </nav>
            </div>
        </header>

        {{-- Konten Utama Publik --}}
        <main class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 py-6 sm:py-10 space-y-6 sm:space-y-8">
            {{-- Hero & Deskripsi Publik --}}
            <div class="text-center max-w-xl mx-auto space-y-2 print:hidden">
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900">
                    Cek Status Cucian Anda
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto leading-relaxed px-2">
                    Pantau progres pengerjaan pakaianmu secara langsung. Cukup masukkan nomor nota untuk melihat perkiraan selesai dan rincian pembayaran.
                </p>
            </div>

            @include('lookup._content', ['isAppLayout' => false])
        </main>

        {{-- Footer Publik --}}
        <footer class="border-t border-slate-200/80 bg-white py-6 text-xs text-slate-500 print:hidden">
            <div class="max-w-4xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2 px-4 sm:px-6">
                <p>&copy; {{ date('Y') }} CUCI.IN. Seluruh hak cipta dilindungi.</p>
                <a
                    href="{{ route('home') }}"
                    class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center rounded px-2 font-semibold text-brand-700 transition hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                >
                    Kembali ke Beranda
                </a>
            </div>
        </footer>

        <x-ui.toast />
        <x-ui.tooltip />
        @livewireScripts
    </body>
    </html>
@endif
