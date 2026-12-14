@php
    $canonicalBase = rtrim((string) config('app.canonical_url', 'https://portal-cuciin.web.id'), '/');
    $canonicalUrl = $canonicalBase.'/';
    $ogImageUrl = $canonicalBase.'/og-image.jpg';
    $rawWhatsapp = preg_replace('/[^0-9]/', '', (string) config('app.outlet_whatsapp', '6282140800577'));
    if (str_starts_with($rawWhatsapp, '0')) {
        $rawWhatsapp = '62'.substr($rawWhatsapp, 1);
    } elseif (str_starts_with($rawWhatsapp, '8')) {
        $rawWhatsapp = '62'.$rawWhatsapp;
    }
    $schemaTelephone = $rawWhatsapp !== '' ? '+'.$rawWhatsapp : null;
    $outletWhatsappUrl = $rawWhatsapp !== '' ? "https://wa.me/{$rawWhatsapp}" : null;

    $outletAddress = trim((string) config('app.outlet_address', ''));
    $outletCity = trim((string) config('app.outlet_city', ''));
    $outletProvince = trim((string) config('app.outlet_province', ''));
    $outletPostalCode = trim((string) config('app.outlet_postal_code', ''));
    $hasPhysicalOutlet = $outletAddress !== '' && $outletCity !== '';
    $outletLocalityLine = trim(implode(', ', array_filter([
        $outletCity,
        trim(implode(' ', array_filter([$outletProvince, $outletPostalCode]))),
    ])));

    // TODO: Lengkapi OUTLET_ADDRESS, OUTLET_CITY, OUTLET_PROVINCE, dan OUTLET_POSTAL_CODE di .env
    // ketika outlet mitra fisik tersedia agar schema otomatis memakai LaundryOrDryCleaner + PostalAddress.
    $structuredData = $hasPhysicalOutlet
        ? array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'LaundryOrDryCleaner',
            'name' => 'CUCI.IN',
            'description' => 'Laundry kiloan dan satuan dengan 1 mesin 1 pelanggan, timbangan presisi desimal, dan pelacakan status cucian real-time menggunakan nomor nota.',
            'url' => $canonicalUrl,
            'telephone' => $schemaTelephone,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $outletAddress,
                'addressLocality' => $outletCity,
                'addressRegion' => $outletProvince !== '' ? $outletProvince : null,
                'postalCode' => $outletPostalCode !== '' ? $outletPostalCode : null,
                'addressCountry' => 'ID',
            ]),
            'openingHoursSpecification' => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens' => '07:00',
                'closes' => '21:00',
            ],
            'paymentAccepted' => 'Tunai, Transfer Bank, QRIS',
            'priceRange' => 'Rp',
        ])
        : array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => 'CUCI.IN',
            'description' => 'Laundry kiloan dan satuan modern dengan 1 mesin 1 pelanggan, timbangan presisi desimal, dan pelacakan status cucian real-time menggunakan nomor nota.',
            'url' => $canonicalUrl,
            'telephone' => $schemaTelephone,
            'areaServed' => 'ID',
            'contactPoint' => $schemaTelephone ? [
                '@type' => 'ContactPoint',
                'telephone' => $schemaTelephone,
                'contactType' => 'customer service',
                'areaServed' => 'ID',
                'availableLanguage' => 'Indonesian',
            ] : null,
        ]);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>Laundry Kiloan &amp; Satuan Modern &amp; Real-Time — CUCI.IN</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('logo.svg') }}">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <meta name="theme-color" content="#0e7490">
        <meta name="description" content="CUCI.IN: laundry kiloan &amp; satuan modern dan real-time. 1 mesin 1 pelanggan, timbangan presisi, dan lacak status cucian pakai nomor nota. Buka setiap hari 07.00–21.00 WIB.">
        <link rel="canonical" href="{{ $canonicalUrl }}">
        <meta name="robots" content="index, follow">

        {{-- Open Graph --}}
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="CUCI.IN">
        <meta property="og:title" content="Laundry Kiloan &amp; Satuan Modern &amp; Real-Time — CUCI.IN">
        <meta property="og:description" content="1 mesin 1 pelanggan, timbangan presisi, lacak status cucian real-time pakai nomor nota. Buka setiap hari 07.00–21.00 WIB.">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:image" content="{{ $ogImageUrl }}">
        <meta property="og:locale" content="id_ID">

        {{-- Twitter/X --}}
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="Laundry Kiloan &amp; Satuan Modern &amp; Real-Time — CUCI.IN">
        <meta name="twitter:description" content="1 mesin 1 pelanggan, timbangan presisi, lacak status cucian real-time pakai nomor nota.">
        <meta name="twitter:image" content="{{ $ogImageUrl }}">

        <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

        @fonts

        <!-- Styles / Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
        @livewireStyles
    </head>
    <body class="bg-slate-50/60 font-sans text-slate-800 antialiased selection:bg-brand-500 selection:text-white" x-data="{ mobileMenuOpen: false }" @keydown.escape.window="mobileMenuOpen = false">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:rounded-xl focus:border focus:border-brand-600 focus:bg-white focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-brand-700 focus:outline-2 focus:outline-offset-2 focus:outline-brand-600"
        >
            Lewati ke konten utama
        </a>

        {{-- Sticky Glassmorphism Header --}}
        <header class="sticky top-0 z-50 border-b border-slate-200 bg-white/90 backdrop-blur-md transition-colors">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                {{-- Logo Brand --}}
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 rounded-lg transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                    <x-app-logo class="size-9" />
                    <span class="text-xl font-extrabold tracking-tight text-slate-900">
                        CUCI<span class="text-brand-700">.IN</span>
                    </span>
                </a>

                {{-- Desktop Navigation Links --}}
                <nav aria-label="Utama" class="hidden md:flex items-center gap-7 text-sm font-medium text-slate-600">
                    <a href="#fitur" class="rounded py-1 transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Fitur Layanan</a>
                    <a href="#estimasi" class="rounded py-1 transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Kalkulator Tarif</a>
                    <a href="#keunggulan" class="rounded py-1 transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Keunggulan</a>
                    <a href="#alur" class="rounded py-1 transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Cara Kerja</a>
                </nav>

                {{-- Action Buttons --}}
                <div class="hidden sm:flex items-center gap-2.5">
                    <a
                        href="{{ route('transactions.lookup') }}"
                        class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50/40 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                    >
                        <x-lucide-search class="size-3.5 text-slate-500" aria-hidden="true" />
                        <span>Lacak Cucian</span>
                    </a>

                    @auth
                        <a
                            href="{{ route('dashboard') }}"
                            class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1.5 rounded-xl bg-brand-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            <x-lucide-layout-dashboard class="size-3.5" aria-hidden="true" />
                            <span>Buka Dashboard</span>
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            <x-lucide-log-in class="size-3.5 text-slate-500" aria-hidden="true" />
                            <span>Masuk</span>
                        </a>

                        @if (Route::has('register'))
                            <a
                                href="{{ route('register') }}"
                                class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1.5 rounded-xl bg-brand-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                            >
                                <span>Daftar</span>
                            </a>
                        @endif
                    @endauth
                </div>

                {{-- Mobile Hamburger Button --}}
                <button
                    type="button"
                    class="flex size-10 pointer-coarse:size-11 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 transition hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 md:hidden"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-expanded="mobileMenuOpen ? 'true' : 'false'"
                    aria-controls="mobile-nav"
                    aria-label="Toggle Navigation Menu"
                >
                    <x-lucide-menu class="size-5" x-show="!mobileMenuOpen" aria-hidden="true" />
                    <x-lucide-x class="size-5" x-show="mobileMenuOpen" x-cloak aria-hidden="true" />
                </button>
            </div>

            {{-- Mobile Dropdown Menu --}}
            <div
                id="mobile-nav"
                x-show="mobileMenuOpen"
                @click.outside="mobileMenuOpen = false"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 -translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 -translate-y-2"
                class="border-b border-slate-200 bg-white px-4 py-4 md:hidden space-y-1"
                x-cloak
            >
                <a href="#fitur" @click="mobileMenuOpen = false" class="flex min-h-10 pointer-coarse:min-h-11 items-center rounded-lg px-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Fitur Layanan</a>
                <a href="#estimasi" @click="mobileMenuOpen = false" class="flex min-h-10 pointer-coarse:min-h-11 items-center rounded-lg px-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Kalkulator Tarif</a>
                <a href="#keunggulan" @click="mobileMenuOpen = false" class="flex min-h-10 pointer-coarse:min-h-11 items-center rounded-lg px-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Keunggulan</a>
                <a href="#alur" @click="mobileMenuOpen = false" class="flex min-h-10 pointer-coarse:min-h-11 items-center rounded-lg px-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Cara Kerja</a>

                <div class="mt-2 pt-3 border-t border-slate-100 flex flex-col gap-2">
                    <a
                        href="{{ route('transactions.lookup') }}"
                        class="flex min-h-11 items-center justify-center gap-2 rounded-xl border border-slate-200 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                    >
                        <x-lucide-search class="size-4 text-slate-500" aria-hidden="true" />
                        <span>Lacak Status Nota</span>
                    </a>

                    @auth
                        <a
                            href="{{ route('dashboard') }}"
                            class="flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand-700 py-2.5 text-xs font-semibold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            <x-lucide-layout-dashboard class="size-4" aria-hidden="true" />
                            <span>Buka Dashboard</span>
                        </a>
                    @else
                        <div class="grid grid-cols-2 gap-2">
                            <a
                                href="{{ route('login') }}"
                                class="flex min-h-11 items-center justify-center gap-1.5 rounded-xl border border-slate-200 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                            >
                                <span>Masuk</span>
                            </a>
                            <a
                                href="{{ route('register') }}"
                                class="flex min-h-11 items-center justify-center gap-1.5 rounded-xl bg-brand-700 py-2.5 text-xs font-semibold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                            >
                                <span>Daftar Akun</span>
                            </a>
                        </div>
                    @endauth
                </div>
            </div>
        </header>

        <main id="main-content" tabindex="-1" class="outline-none">
            {{-- Hero Section --}}
            <section class="relative overflow-hidden bg-brand-50/40 pt-12 pb-16 sm:pt-20 sm:pb-24">

                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-3xl text-center">
                        {{-- Main Headline --}}
                        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                            Laundry Kiloan &amp; Satuan <span class="text-brand-700">Modern &amp; Real-Time</span>
                        </h1>

                        {{-- Subheadline --}}
                        <p class="mt-4 text-base text-slate-600 sm:text-lg leading-relaxed">
                            Nikmati kemudahan mencuci tanpa rasa cemas. Timbangan presisi, pakaian tidak pernah dicampur, dan Anda dapat memantau status cucian langsung dari ponsel menggunakan kode nota.
                        </p>

                        {{-- Quick Tracking Box Form --}}
                        <div class="mt-8 mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-2.5 sm:p-3">
                            <search aria-label="Lacak status cucian">
                                <form action="{{ route('transactions.lookup') }}" method="GET" class="flex flex-col sm:flex-row items-center gap-2" novalidate>
                                    <div class="relative w-full flex-1">
                                        <label for="landing-tracking-code" class="sr-only">Kode Nota Transaksi</label>
                                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                                            <x-lucide-receipt class="size-4.5" aria-hidden="true" />
                                        </div>
                                        <input
                                            id="landing-tracking-code"
                                            type="text"
                                            name="code"
                                            placeholder="Masukkan kode nota (contoh: TRX-20261024-0001)..."
                                            required
                                            class="min-h-11 w-full rounded-xl border border-slate-200/80 bg-slate-50/70 py-2.5 pl-10 pr-4 text-base sm:text-sm font-mono text-slate-900 placeholder:text-slate-500 placeholder:font-sans focus:border-brand-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                                        >
                                    </div>
                                    <button
                                        type="submit"
                                        class="w-full sm:w-auto inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-brand-700 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 shrink-0 cursor-pointer"
                                    >
                                        <span>Lacak Sekarang</span>
                                        <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                                    </button>
                                </form>
                            </search>
                            <p class="mt-2.5 text-center text-xs text-slate-500">
                                Tanpa perlu login. Cukup ketik kode transaksi yang tercetak pada struk thermal Anda.
                            </p>
                        </div>

                        {{-- Trust Value Badges --}}
                        <div class="mt-10 flex flex-wrap items-center justify-center gap-3 text-xs font-medium text-slate-700">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200/80 bg-white px-3 py-1.5">
                                <x-lucide-shield-check class="size-3.5 text-emerald-600" aria-hidden="true" />
                                1 Mesin 1 Pelanggan
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200/80 bg-white px-3 py-1.5">
                                <x-lucide-scale class="size-3.5 text-brand-700" aria-hidden="true" />
                                Timbangan Akurat Desimal
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200/80 bg-white px-3 py-1.5">
                                <x-lucide-clock class="size-3.5 text-sky-700" aria-hidden="true" />
                                Estimasi Selesai Tepat
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200/80 bg-white px-3 py-1.5">
                                <x-lucide-printer class="size-3.5 text-slate-600" aria-hidden="true" />
                                Struk Thermal Resmi
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Fitur Layanan --}}
            <section id="fitur" class="scroll-mt-20 border-t border-slate-200 bg-white py-16 sm:py-20">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                            <x-lucide-layers class="size-3.5" aria-hidden="true" />
                            <span>Fitur Layanan</span>
                        </div>
                        <h2 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                            Semua Kebutuhan Laundry dalam Satu Sistem
                        </h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Dari penerimaan cucian hingga pembayaran, semuanya tercatat rapi dan bisa Anda pantau.
                        </p>
                    </div>

                    <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        {{-- Fitur 1 --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:border-brand-300">
                            <div class="flex size-11 items-center justify-center rounded-xl border border-brand-200/70 bg-brand-50 text-brand-700">
                                <x-lucide-search class="size-5" aria-hidden="true" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-slate-900">Lacak dengan Kode Nota</h3>
                            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600">
                                Cek status cucian kapan saja tanpa login, cukup dengan kode transaksi.
                            </p>
                        </div>

                        {{-- Fitur 2 --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:border-brand-300">
                            <div class="flex size-11 items-center justify-center rounded-xl border border-sky-200/70 bg-sky-50 text-sky-700">
                                <x-lucide-history class="size-5" aria-hidden="true" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-slate-900">Riwayat Status</h3>
                            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600">
                                Lihat tahapan cucian dari Diterima, Diproses, hingga Selesai beserta waktunya.
                            </p>
                        </div>

                        {{-- Fitur 3 --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:border-brand-300">
                            <div class="flex size-11 items-center justify-center rounded-xl border border-emerald-200/70 bg-emerald-50 text-emerald-700">
                                <x-lucide-zap class="size-5" aria-hidden="true" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-slate-900">Pilihan Layanan &amp; Prioritas</h3>
                            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600">
                                Reguler, Express, hingga Super Express. Cucian dikerjakan sesuai prioritas layanan yang dipilih.
                            </p>
                        </div>

                        {{-- Fitur 4 --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:border-brand-300">
                            <div class="flex size-11 items-center justify-center rounded-xl border border-amber-200/70 bg-amber-50 text-amber-700">
                                <x-lucide-wallet class="size-5" aria-hidden="true" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-slate-900">Pembayaran Tercatat</h3>
                            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600">
                                Tunai, transfer bank, atau QRIS, semuanya terhubung ke transaksi dan struk Anda.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Interactive Pricing & Duration Calculator --}}
            <section id="estimasi" class="scroll-mt-20 border-y border-slate-200 bg-white py-16 sm:py-20">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                            <x-lucide-calculator class="size-3.5" aria-hidden="true" />
                            <span>Simulasi Biaya &amp; Durasi</span>
                        </div>
                        <h2 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                            Kalkulator Estimasi Biaya Laundry
                        </h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Hitung perkiraan total tagihan dan waktu pengerjaan secara transparan sebelum mengantar pakaian Anda.
                        </p>
                    </div>

                    @php
                        $dbServices = ($calculatorServices ?? collect());
                        $calculatorPackages = $dbServices->isNotEmpty()
                            ? $dbServices->map(fn ($service) => [
                                'key' => 'svc_'.$service->id,
                                'id' => (int) $service->id,
                                'name' => (string) $service->name,
                                'price' => (float) $service->price,
                                'unit' => (string) ($service->unit ?? 'kg'),
                                'unit_label' => (string) $service->unit_label,
                                'duration' => (int) $service->estimated_duration,
                                'duration_label' => (string) $service->duration_label,
                                'minimum_order' => (float) ($service->minimum_order ?? 1),
                                'is_express' => (bool) $service->is_express,
                                'note' => filled($service->description)
                                    ? (string) $service->description
                                    : 'Layanan laundry higienis, rapi, dan dikemas bersih oleh tim CUCI.IN.',
                            ])->values()->all()
                            : [
                                [
                                    'key' => 'reguler',
                                    'id' => 0,
                                    'name' => 'Cuci + Setrika',
                                    'price' => 10000.0,
                                    'unit' => 'kg',
                                    'unit_label' => 'Kg',
                                    'duration' => 48,
                                    'duration_label' => '48 Jam (2 Hari)',
                                    'minimum_order' => 2.0,
                                    'is_express' => false,
                                    'note' => 'Cuci bersih, keringkan, dan setrika rapi siap pakai.',
                                ],
                                [
                                    'key' => 'kering',
                                    'id' => 0,
                                    'name' => 'Cuci Kering',
                                    'price' => 7000.0,
                                    'unit' => 'kg',
                                    'unit_label' => 'Kg',
                                    'duration' => 48,
                                    'duration_label' => '48 Jam (2 Hari)',
                                    'minimum_order' => 2.0,
                                    'is_express' => false,
                                    'note' => 'Cuci dan keringkan higienis, tanpa setrika.',
                                ],
                                [
                                    'key' => 'setrika',
                                    'id' => 0,
                                    'name' => 'Setrika',
                                    'price' => 5000.0,
                                    'unit' => 'kg',
                                    'unit_label' => 'Kg',
                                    'duration' => 24,
                                    'duration_label' => '24 Jam (1 Hari)',
                                    'minimum_order' => 1.0,
                                    'is_express' => false,
                                    'note' => 'Setrika uap rapi untuk pakaian bersih Anda.',
                                ],
                                [
                                    'key' => 'express',
                                    'id' => 0,
                                    'name' => 'Cuci Express',
                                    'price' => 15000.0,
                                    'unit' => 'kg',
                                    'unit_label' => 'Kg',
                                    'duration' => 6,
                                    'duration_label' => '6 Jam (Kilat)',
                                    'minimum_order' => 2.0,
                                    'is_express' => true,
                                    'note' => 'Cuci + setrika prioritas selesai di hari yang sama.',
                                ],
                            ];
                        $calculatorServicesMap = collect($calculatorPackages)->keyBy('key')->all();
                        $defaultCalculatorKey = $calculatorPackages[0]['key'];
                    @endphp

                    {{-- Alpine.js Calculator Card --}}
                    <div
                        class="mx-auto mt-10 max-w-3xl rounded-2xl border border-slate-200 bg-slate-50/40 p-5 sm:p-8"
                        x-data="{
                            selectedService: @js($defaultCalculatorKey),

                            weight: 1,
                            weightValues: [1, 5, 10, 20],

                            services: @js($calculatorServicesMap),

                            get current() {
                                return this.services[this.selectedService] || Object.values(this.services)[0];
                            },

                            get selectedWeight() {
                                return this.weightValues[this.weight] ?? 1;
                            },

                            get minimumOrder() {
                                const min = Number(this.current?.minimum_order);
                                return Number.isFinite(min) && min > 0 ? min : 0;
                            },

                            get billableWeight() {
                                return this.minimumOrder > 0
                                    ? Math.max(this.selectedWeight, this.minimumOrder)
                                    : this.selectedWeight;
                            },

                            get isMinimumApplied() {
                                return this.minimumOrder > 0 && this.selectedWeight < this.minimumOrder;
                            },

                            get unitSuffix() {
                                return this.current?.unit_label || 'Kg';
                            },

                            get total() {
                                return Math.round(this.billableWeight * (Number(this.current?.price) || 0));
                            },

                            formatMoney(val) {
                                return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
                            },

                            formatQty(val) {
                                const num = Number(val || 0);
                                return Number.isInteger(num)
                                    ? String(num)
                                    : num.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 2 });
                            }
                        }"
                    >
                        {{-- Step 1: Pilih Paket Layanan --}}
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-900">
                                1. Pilih Paket Layanan
                            </p>
                            <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-2" role="group" aria-label="Pilihan paket layanan">
                                @foreach ($calculatorPackages as $pkg)
                                    <button
                                        type="button"
                                        :aria-pressed="selectedService === @js($pkg['key']) ? 'true' : 'false'"
                                        class="flex min-h-14 items-center justify-between gap-3 rounded-xl border p-3.5 text-left transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                        :class="selectedService === @js($pkg['key']) ? 'border-brand-600 bg-white ring-2 ring-brand-500/20' : 'border-slate-200 bg-white hover:border-slate-300'"
                                        @click="selectedService = @js($pkg['key'])"
                                    >
                                        <div class="min-w-0">
                                            <p class="text-sm font-bold text-slate-900">{{ $pkg['name'] }}</p>
                                            <p class="text-xs text-slate-500">
                                                Estimasi {{ $pkg['duration_label'] }}@if ($pkg['minimum_order'] > 1) &middot; Min. {{ rtrim(rtrim(number_format($pkg['minimum_order'], 2, ',', '.'), '0'), ',') }} {{ $pkg['unit_label'] }}@endif
                                            </p>
                                        </div>
                                        <span class="shrink-0 font-mono text-xs font-extrabold text-brand-700 tabular-nums">
                                            Rp {{ number_format($pkg['price'], 0, ',', '.') }} /{{ strtolower($pkg['unit_label']) }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Step 2: Slider Berat / Kuantitas Cucian --}}
                        <div class="mt-6 border-t border-slate-200/80 pt-6">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="calc-weight" class="text-xs font-bold uppercase tracking-wider text-slate-900">
                                    2. Perkiraan Berat / Kuantitas
                                </label>

                                <span class="font-mono text-xs font-semibold text-slate-600 tabular-nums"
                                    x-text="'(' + formatQty(billableWeight) + ' ' + unitSuffix + ' × ' + formatMoney(current.price) + ')'">
                                </span>
                            </div>

                            <div class="mt-3">
                                <input
                                    id="calc-weight"
                                    type="range"
                                    min="0"
                                    max="3"
                                    step="1"
                                    x-model="weight"
                                    :aria-valuetext="selectedWeight + ' ' + unitSuffix"
                                    class="h-6 w-full cursor-pointer rounded-lg bg-transparent accent-brand-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600"
                                >
                                <div class="mt-1 flex justify-between font-mono text-xs text-slate-600 tabular-nums">
                                    <span x-text="'1 ' + unitSuffix">1 Kg</span>
                                    <span x-text="'5 ' + unitSuffix">5 Kg</span>
                                    <span x-text="'10 ' + unitSuffix">10 Kg</span>
                                    <span x-text="'20 ' + unitSuffix">20 Kg</span>
                                </div>
                            </div>
                        </div>

                        {{-- Output Panel: Estimasi Biaya & Waktu --}}
                        <div class="mt-6 rounded-xl border border-brand-200 bg-brand-50/70 p-5" role="status" aria-live="polite">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-xs font-semibold text-slate-600" x-text="current.name"></p>
                                    <div class="mt-1 flex flex-wrap items-baseline gap-2">
                                        <span class="font-mono text-3xl font-extrabold text-slate-900 tabular-nums" x-text="formatMoney(total)"></span>
                                        <span class="font-mono text-xs text-slate-600 tabular-nums" x-text="'(' + formatQty(billableWeight) + ' ' + unitSuffix + ' × ' + formatMoney(current.price) + ')'"></span>
                                    </div>
                                    <p
                                        x-show="isMinimumApplied"
                                        x-cloak
                                        class="mt-1 text-xs font-semibold text-amber-800"
                                        x-text="'Dikenai tagihan minimum ' + formatQty(minimumOrder) + ' ' + unitSuffix + ' (input ' + formatQty(selectedWeight) + ' ' + unitSuffix + ').'"
                                    ></p>
                                    <p class="mt-1 text-xs text-slate-600" x-text="current.note"></p>
                                </div>

                                <div class="shrink-0 border-t border-slate-200/80 pt-3 text-left sm:border-t-0 sm:pt-0 sm:text-right">
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-sky-800">
                                        <x-lucide-clock class="size-3.5" aria-hidden="true" />
                                        Estimasi Selesai:
                                    </span>
                                    <p class="font-mono text-lg font-bold text-slate-900 tabular-nums" x-text="current.duration_label || (current.duration + ' Jam')"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 4 Pilar Keunggulan CUCI.IN --}}
            <section id="keunggulan" class="scroll-mt-20 py-16 sm:py-20">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                            <x-lucide-award class="size-3.5" aria-hidden="true" />
                            <span>Jaminan Kepuasan</span>
                        </div>
                        <h2 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                            Mengapa Memilih Layanan CUCI.IN?
                        </h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Standar operasional higienis yang dirancang khusus untuk kenyamanan dan ketenangan Anda.
                        </p>
                    </div>

                    <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                        {{-- Keunggulan 1 --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:border-brand-300">
                            <div class="flex size-11 items-center justify-center rounded-xl border border-brand-200/70 bg-brand-50 text-brand-700">
                                <x-lucide-shield-check class="size-5.5" aria-hidden="true" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-slate-900">1 Mesin 1 Pelanggan</h3>
                            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600">
                                Pakaian Anda tidak pernah dicampur dengan pakaian orang lain untuk menjamin kebersihan maksimal dan mencegah tertukar.
                            </p>
                        </div>

                        {{-- Keunggulan 2 --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:border-brand-300">
                            <div class="flex size-11 items-center justify-center rounded-xl border border-emerald-200/70 bg-emerald-50 text-emerald-700">
                                <x-lucide-scale class="size-5.5" aria-hidden="true" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-slate-900">Timbangan Presisi Desimal</h3>
                            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600">
                                Penimbangan digital akurat hingga desimal 0,1 kg tanpa pembulatan sepihak yang merugikan pelanggan.
                            </p>
                        </div>

                        {{-- Keunggulan 3 --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:border-brand-300">
                            <div class="flex size-11 items-center justify-center rounded-xl border border-sky-200/70 bg-sky-50 text-sky-700">
                                <x-lucide-activity class="size-5.5" aria-hidden="true" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-slate-900">Pelacakan Real-Time</h3>
                            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600">
                                Ketahui posisi cucian Anda: Diterima, Diproses, Selesai, atau Diambil hanya dengan nomor nota tanpa harus menelepon outlet.
                            </p>
                        </div>

                        {{-- Keunggulan 4 --}}
                        <div class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:border-brand-300">
                            <div class="flex size-11 items-center justify-center rounded-xl border border-amber-200/70 bg-amber-50 text-amber-700">
                                <x-lucide-printer class="size-5.5" aria-hidden="true" />
                            </div>
                            <h3 class="mt-4 text-base font-bold text-slate-900">Struk Thermal &amp; QRIS</h3>
                            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600">
                                Menerima pembayaran fleksibel (Tunai, QRIS, Bank Transfer) dengan bukti struk thermal fisik dan riwayat digital sah.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Alur Layanan Mudah (Cara Kerja) --}}
            <section id="alur" class="scroll-mt-20 border-t border-slate-200 bg-slate-50/50 py-16 sm:py-20">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <div class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                            <x-lucide-route class="size-3.5" aria-hidden="true" />
                            <span>Proses Cepat &amp; Praktis</span>
                        </div>
                        <h2 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                            3 Langkah Mudah Menggunakan CUCI.IN
                        </h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Pengalaman mencuci tanpa ribet dari awal penyerahan hingga pakaian kembali wangi ke tangan Anda.
                        </p>
                    </div>

                    <div class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-3 md:gap-8">
                        {{-- Step 1 --}}
                        <div class="relative rounded-2xl border border-slate-200 bg-white p-6 text-center">
                            <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-brand-700 font-mono text-lg font-bold text-white">
                                1
                            </div>
                            <h3 class="mt-4 text-base font-bold text-slate-900">Antar Pakaian ke Kasir</h3>
                            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600">
                                Kasir menimbang pakaian dengan timbangan digital, menginput rincian ke sistem POS, dan memberikan struk nota resmi.
                            </p>
                        </div>

                        {{-- Step 2 --}}
                        <div class="relative rounded-2xl border border-slate-200 bg-white p-6 text-center">
                            <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-brand-700 font-mono text-lg font-bold text-white">
                                2
                            </div>
                            <h3 class="mt-4 text-base font-bold text-slate-900">Pantau Progres dari Rumah</h3>
                            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600">
                                Masukkan kode transaksi pada menu Lacak Cucian di website untuk melihat tahapan cuci dan estimasi selesai secara langsung.
                            </p>
                        </div>

                        {{-- Step 3 --}}
                        <div class="relative rounded-2xl border border-slate-200 bg-white p-6 text-center">
                            <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-brand-700 font-mono text-lg font-bold text-white">
                                3
                            </div>
                            <h3 class="mt-4 text-base font-bold text-slate-900">Ambil &amp; Pakaian Siap Pakai</h3>
                            <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600">
                                Begitu status berubah menjadi Selesai, ambil cucian Anda yang sudah wangi, bersih, dan rapi terbungkus plastik pelindung.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- CTA Banner --}}
            <section class="py-16">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="relative overflow-hidden rounded-3xl bg-brand-700 p-8 sm:p-12 text-white">

                        <div class="relative z-10 max-w-2xl">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-950/30 px-3 py-1 text-xs font-semibold text-white">
                                <x-lucide-sparkles class="size-3.5" aria-hidden="true" />
                                Outlet Laundry Terpercaya
                            </span>
                            <h2 class="mt-4 text-2xl font-bold tracking-tight sm:text-4xl">
                                Sudah Punya Nota Cucian? Cek Status Pakaian Anda Sekarang!
                            </h2>
                            <p class="mt-3 text-sm text-brand-100 leading-relaxed sm:text-base">
                                Tidak perlu repot menanyakan ke kasir. Cukup masukkan nomor transaksi dan dapatkan pembaruan status pengerjaan secara instan.
                            </p>

                            <div class="mt-6 flex flex-wrap items-center gap-3">
                                <a
                                    href="{{ route('transactions.lookup') }}"
                                    class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-brand-700 transition hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                                >
                                    <x-lucide-search class="size-4" aria-hidden="true" />
                                    <span>Lacak Status Nota Sekarang</span>
                                </a>
                                <a
                                    href="{{ route('login') }}"
                                    class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-white/30 bg-brand-950/30 px-5 py-3 text-sm font-semibold text-white transition hover:bg-brand-950/45 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                                >
                                    <span>Masuk ke Akun</span>
                                    <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        {{-- Footer --}}
        <footer class="border-t border-slate-200 bg-slate-50/70 pt-14 pb-8 text-sm text-slate-600">
            <h2 class="sr-only">Informasi dan Tautan Footer</h2>
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-10 sm:grid-cols-2 lg:grid-cols-12">
                    {{-- Kolom 1: Profil Brand & Jam Operasional --}}
                    <div class="sm:col-span-2 lg:col-span-5">
                        <div class="flex items-center gap-2.5">
                            <x-app-logo class="size-8" />
                            <span class="text-lg font-extrabold tracking-tight text-slate-900">
                                CUCI<span class="text-brand-700">.IN</span>
                            </span>
                        </div>
                        <p class="mt-3 max-w-md text-sm leading-relaxed text-slate-600">
                            Layanan laundry kiloan dengan pencatatan nota digital, timbangan akurat, dan pelacakan status cucian langsung dari ponsel Anda.
                        </p>
                        @if ($hasPhysicalOutlet)
                            <address class="mt-4 flex max-w-md items-start gap-2 text-xs leading-relaxed text-slate-600 not-italic">
                                <x-lucide-map-pin class="mt-0.5 size-4 shrink-0 text-brand-700" aria-hidden="true" />
                                <span>{{ $outletAddress }}, {{ $outletLocalityLine }}</span>
                            </address>
                        @endif
                        <div class="mt-5 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700">
                            <span class="inline-flex size-2 rounded-full bg-emerald-500" aria-hidden="true"></span>
                            <span>Buka Setiap Hari · 07.00 – 21.00 WIB</span>
                        </div>
                    </div>

                    {{-- Kolom 2: Jelajahi --}}
                    <div class="lg:col-span-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Jelajahi</h3>
                        <nav aria-label="Tautan halaman" class="mt-3">
                            <ul class="space-y-1.5">
                                <li>
                                    <a href="#fitur" class="inline-flex items-center rounded py-1 transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Fitur Layanan</a>
                                </li>
                                <li>
                                    <a href="#estimasi" class="inline-flex items-center rounded py-1 transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Kalkulator Tarif</a>
                                </li>
                                <li>
                                    <a href="#keunggulan" class="inline-flex items-center rounded py-1 transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Keunggulan</a>
                                </li>
                                <li>
                                    <a href="#alur" class="inline-flex items-center rounded py-1 transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Cara Kerja</a>
                                </li>
                            </ul>
                        </nav>
                    </div>

                    {{-- Kolom 3: Pelanggan --}}
                    <div class="lg:col-span-2">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Pelanggan</h3>
                        <nav aria-label="Akses pelanggan" class="mt-3">
                            <ul class="space-y-1.5">
                                <li>
                                    <a href="{{ route('transactions.lookup') }}" class="inline-flex items-center rounded py-1 transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Lacak Status Nota</a>
                                </li>
                                <li>
                                    <a href="{{ route('login') }}" class="inline-flex items-center rounded py-1 transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Masuk Akun</a>
                                </li>
                                @if (Route::has('register'))
                                    <li>
                                        <a href="{{ route('register') }}" class="inline-flex items-center rounded py-1 transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">Daftar Pelanggan</a>
                                    </li>
                                @endif
                            </ul>
                        </nav>
                    </div>

                    {{-- Kolom 4: Informasi Layanan --}}
                    <div class="sm:col-span-2 lg:col-span-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Informasi Layanan</h3>
                        <ul class="mt-3 space-y-2.5 text-xs leading-relaxed text-slate-600">
                            <li class="flex items-start gap-2">
                                <x-lucide-receipt class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" />
                                <span>Pelacakan status cucian tanpa login memakai kode nota transaksi.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <x-lucide-clock class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" />
                                <span>Estimasi selesai transparan sesuai layanan kiloan maupun satuan.</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <x-lucide-shield-check class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" />
                                <span>Penanganan keluhan terhubung langsung dengan nomor nota cucian.</span>
                            </li>
                            @if ($outletWhatsappUrl)
                                <li class="flex items-start gap-2">
                                    <x-lucide-message-circle class="mt-0.5 size-4 shrink-0 text-emerald-600" aria-hidden="true" />
                                    <a
                                        href="{{ $outletWhatsappUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="font-semibold text-brand-700 transition hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    >
                                        WhatsApp Layanan Pelanggan ({{ $schemaTelephone }})
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>

                <div class="mt-10 flex flex-col items-center justify-between gap-4 border-t border-slate-200/80 pt-6 text-xs text-slate-500 sm:flex-row">
                    <p>&copy; {{ date('Y') }} CUCI.IN. Seluruh hak cipta dilindungi.</p>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-md border border-slate-200 bg-white px-2.5 py-1 font-medium text-slate-700">Tunai</span>
                        <span class="rounded-md border border-slate-200 bg-white px-2.5 py-1 font-medium text-slate-700">Transfer Bank</span>
                        <span class="rounded-md border border-slate-200 bg-white px-2.5 py-1 font-medium text-slate-700">QRIS</span>
                    </div>
                </div>
            </div>
        </footer>

        <x-ui.toast />
        <x-ui.tooltip />

        {{-- Memuat Alpine.js (dibundel Livewire) agar kalkulator & menu mobile interaktif --}}
        @livewireScripts
    </body>
</html>