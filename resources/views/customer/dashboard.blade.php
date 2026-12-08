<x-layouts::app title="Dashboard Pelanggan">
    <div class="space-y-6">
        {{-- Banner Sapaan Pelanggan & Aksi Cepat --}}
        <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        Selamat Datang, {{ auth()->user()->name }}
                    </h1>
                    <p class="mt-2 max-w-xl text-sm text-slate-600">
                        Pantau status cucian dan riwayat nota laundry Anda kapan saja.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <x-ui.button :href="route('customer.transactions.index')" size="md">
                        <x-lucide-receipt class="size-4" aria-hidden="true" />
                        <span>Riwayat Transaksi</span>
                    </x-ui.button>
                    <x-ui.button :href="route('transactions.lookup')" variant="secondary" size="md">
                        <x-lucide-search class="size-4" aria-hidden="true" />
                        <span>Lacak Kode Nota</span>
                    </x-ui.button>
                </div>
            </div>
        </div>

        @if ($customer === null && auth()->user()?->google_id)
            <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 p-4 sm:flex-row sm:items-center sm:justify-between">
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

        {{-- Kartu Ringkasan Statistik Monolitik (FR-27) --}}
        <section aria-label="Ringkasan akun Anda" class="grid grid-cols-2 overflow-hidden rounded-2xl border border-slate-200 bg-white lg:grid-cols-4">
            {{-- Kartu 1: Cucian Berjalan --}}
            <div class="border-b border-r border-slate-200 p-4 sm:p-5 lg:border-b-0 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Cucian berjalan</p>
                <div class="mt-3 flex flex-wrap items-baseline gap-x-2 gap-y-1 sm:mt-4">
                    <p class="text-2xl font-semibold tracking-tight tabular-nums text-brand-700 sm:text-3xl">
                        {{ $stats['active_count'] }}
                    </p>
                    <span class="text-xs font-medium text-slate-500">Nota Aktif</span>
                </div>
                <p class="mt-2 text-xs text-slate-500">Sedang dikerjakan di outlet</p>
            </div>

            {{-- Kartu 2: Menunggu Pelunasan --}}
            <div class="border-b border-slate-200 p-4 sm:p-5 lg:border-b-0 lg:border-r lg:p-6">
                <p class="text-sm font-medium text-slate-600">Menunggu pelunasan</p>
                <p class="mt-3 text-xl font-semibold tracking-tight tabular-nums {{ $stats['unpaid_amount'] > 0 ? 'text-amber-800' : 'text-slate-900' }} sm:mt-4 sm:text-2xl xl:text-3xl">
                    <x-ui.money :value="$stats['unpaid_amount']" />
                </p>
                <p class="mt-2 text-xs text-slate-500">
                    {{ $stats['unpaid_amount'] > 0 ? 'Dapat dilunasi saat pengambilan' : 'Semua tagihan lunas' }}
                </p>
            </div>

            {{-- Kartu 3: Total Transaksi --}}
            <div class="border-r border-slate-200 p-4 sm:p-5 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Total riwayat nota</p>
                <div class="mt-3 flex flex-wrap items-baseline gap-x-2 gap-y-1 sm:mt-4">
                    <p class="text-2xl font-semibold tracking-tight tabular-nums text-slate-900 sm:text-3xl">
                        {{ $stats['total_count'] }}
                    </p>
                    <span class="text-xs font-medium text-slate-500">Nota Laundry</span>
                </div>
                <p class="mt-2 text-xs text-slate-500">Riwayat sejak akun terdaftar</p>
            </div>

            {{-- Kartu 4: Pengaduan Aktif (FR-27) --}}
            <a
                href="{{ route('customer.complaints.index') }}"
                class="block p-4 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 sm:p-5 lg:p-6"
            >
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-medium text-slate-600">Pengaduan aktif</p>
                    <x-lucide-arrow-right class="size-4 shrink-0 text-slate-500" aria-hidden="true" />
                </div>
                <div class="mt-3 flex flex-wrap items-baseline gap-x-2 gap-y-1 sm:mt-4">
                    <p class="text-2xl font-semibold tracking-tight tabular-nums {{ ($stats['active_complaints_count'] ?? 0) > 0 ? 'text-rose-700' : 'text-slate-900' }} sm:text-3xl">
                        {{ $stats['active_complaints_count'] ?? 0 }}
                    </p>
                    <span class="text-xs font-medium text-slate-500">Tiket Kendala</span>
                </div>
                <p class="mt-2 text-xs text-slate-500">
                    {{ ($stats['active_complaints_count'] ?? 0) > 0 ? 'Sedang ditangani tim staf' : 'Tidak ada komplain aktif' }}
                </p>
            </a>
        </section>

        {{-- Banner Notifikasi Jika Ada Tiket Komplain Ditangani (FR-27) --}}
        @if (!empty($activeComplaints) && $activeComplaints->isNotEmpty())
            <div class="rounded-2xl border border-rose-200 bg-rose-50/60 p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-3">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                            <x-lucide-alert-triangle class="size-5" aria-hidden="true" />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-rose-900">
                                Anda Memiliki {{ $activeComplaints->count() }} Pengaduan Cucian yang Sedang Ditangani
                            </h2>
                            <p class="mt-0.5 text-sm text-rose-700/90">
                                Tiket terbaru: <span class="font-mono font-semibold">{{ $activeComplaints->first()->complaint_code }}</span> &mdash;
                                {{ $activeComplaints->first()->subject }} (Status: {{ $activeComplaints->first()->status }})
                            </p>
                        </div>
                    </div>
                    <a
                        href="{{ route('customer.complaints.show', $activeComplaints->first()) }}"
                        class="inline-flex min-h-11 shrink-0 items-center gap-2 self-start whitespace-nowrap rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 sm:self-auto"
                    >
                        <span>Lihat Respons Petugas</span>
                        <x-lucide-arrow-right class="size-4 shrink-0" aria-hidden="true" />
                    </a>
                </div>
            </div>
        @endif

        {{-- Section Utama: Cucian Aktif & Status Pelacakan (FR-27) --}}
        <section id="cucian-aktif" class="scroll-mt-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <div class="flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-lucide-activity class="size-4.5 text-brand-700" aria-hidden="true" />
                        <h2 class="text-lg font-semibold tracking-tight text-slate-900">Cucian Sedang Berjalan</h2>
                        <x-ui.badge tone="brand" size="xs">
                            {{ $stats['active_count'] }} Aktif
                        </x-ui.badge>
                    </div>
                    <p class="mt-1 text-sm text-slate-500">
                        Pantau proses pengerjaan cucian aktif Anda dari tahap Diterima hingga Selesai siap diambil.
                    </p>
                </div>
                @if ($stats['active_count'] > 0)
                    <a
                        href="{{ route('customer.transactions.index') }}"
                        class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center gap-1 self-start whitespace-nowrap rounded py-1 text-sm font-semibold text-brand-700 transition hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:self-auto"
                    >
                        <span>Lihat Semua Transaksi</span>
                        <x-lucide-arrow-right class="size-4 shrink-0" aria-hidden="true" />
                    </a>
                @endif
            </div>

            @if ($stats['active_count'] === 0)
                {{-- State ketika tidak ada cucian yang sedang diproses --}}
                <div class="py-12 text-center">
                    <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                        <x-lucide-check-circle-2 class="size-6" aria-hidden="true" />
                    </div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-900">Tidak Ada Cucian Aktif</h3>
                    <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">
                        Semua pakaian cucian Anda telah selesai diambil, atau Anda belum menyerahkan pakaian baru di gerai CUCI.IN.
                    </p>
                    <div class="mt-5 flex justify-center gap-3">
                        <x-ui.button :href="route('customer.transactions.index')" size="sm">
                            <span>Lihat Riwayat Sebelumnya</span>
                            <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                        </x-ui.button>
                    </div>
                </div>
            @elseif ($activeTransactions->isEmpty())
                <div class="py-10 text-center">
                    <p class="text-sm font-semibold text-slate-900">Tidak ada nota aktif di halaman ini</p>
                    <p class="mt-1 text-xs text-slate-500">Pilih halaman sebelumnya pada navigasi di bawah untuk melihat cucian aktif Anda.</p>
                </div>
            @else
                {{-- Daftar Card Cucian Aktif dengan Stepper Visual Lifecycle --}}
                <div class="mt-5 space-y-4">
                    @foreach ($activeTransactions as $trx)
                        @php
                            $statusVal = $trx->status instanceof \App\Enums\TransactionStatus ? $trx->status->value : (string) $trx->status;
                            $paid = $trx->total_paid;
                            $remaining = max(0.0, (float) $trx->total_amount - $paid);
                            $isPaidOff = $remaining <= 0;

                            // Indeks tahap stepper: Diterima (1), Diproses (2), Selesai (3), Diambil (4)
                            $currentStep = match ($statusVal) {
                                'Diterima' => 1,
                                'Diproses' => 2,
                                'Selesai' => 3,
                                'Diambil' => 4,
                                default => 1,
                            };
                        @endphp
                        <div class="rounded-xl border border-slate-200 bg-slate-50/40 p-4 transition hover:border-brand-200 hover:bg-white sm:p-5">
                            <div class="flex flex-col gap-3 border-b border-slate-200/70 pb-3.5 sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-mono text-sm font-bold text-slate-900">
                                        {{ $trx->transaction_code }}
                                    </span>
                                    @if ($statusVal === 'Selesai')
                                        <x-ui.badge tone="success" size="sm" dot>
                                            Siap Diambil di Gerai
                                        </x-ui.badge>
                                    @elseif ($statusVal === 'Diproses')
                                        <x-ui.badge tone="warning" size="sm" dot>
                                            Sedang Dicuci / Disetrika
                                        </x-ui.badge>
                                    @else
                                        <x-ui.badge tone="info" size="sm" dot>
                                            Diterima / Antrean
                                        </x-ui.badge>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 font-mono text-xs text-slate-500">
                                    <span>Masuk: {{ $trx->created_at->translatedFormat('d M Y, H:i') }}</span>
                                    @if ($trx->estimated_completed_at)
                                        <span class="text-slate-500" aria-hidden="true">&bull;</span>
                                        <span class="font-medium text-brand-700">Estimasi: {{ $trx->estimated_completed_at->translatedFormat('d M Y, H:i') }}</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Visual Stepper Lifecycle Cucian (PRD BR-06) --}}
                            <div class="px-1 py-5 sm:px-4">
                                <div class="relative">
                                    {{-- Track pembatas agar w-1/2 dan w-full berhenti tepat di lingkaran tahap 2 & 3 --}}
                                    <div class="absolute left-6 right-6 top-3.5 h-1 -translate-y-1/2 overflow-hidden rounded-full bg-slate-200" aria-hidden="true">
                                        <div class="h-full rounded-full bg-brand-700 transition-all duration-500 {{ match ($currentStep) { 1 => 'w-0', 2 => 'w-1/2', 3 => 'w-full', default => 'w-0' } }}"></div>
                                    </div>

                                    {{-- Titik-titik tahap --}}
                                    <ol aria-label="Tahap pengerjaan cucian: {{ $statusVal }}" class="relative flex justify-between">
                                        {{-- Step 1: Diterima --}}
                                        <li @if ($currentStep === 1) aria-current="step" @endif class="flex flex-col items-center text-center">
                                            <div class="flex size-7 items-center justify-center rounded-full {{ $currentStep >= 1 ? 'bg-brand-700 text-white ring-4 ring-brand-100' : 'bg-slate-200 text-slate-500' }} text-xs font-bold transition">
                                                @if ($currentStep > 1)
                                                    <x-lucide-check class="size-4" aria-hidden="true" />
                                                @else
                                                    1
                                                @endif
                                            </div>
                                            <p class="mt-2 text-xs font-bold {{ $currentStep >= 1 ? 'text-slate-900' : 'text-slate-500' }}">Diterima</p>
                                            <p class="hidden text-xs text-slate-500 sm:block">Ditimbang di kasir</p>
                                        </li>

                                        {{-- Step 2: Diproses --}}
                                        <li @if ($currentStep === 2) aria-current="step" @endif class="flex flex-col items-center text-center">
                                            <div class="flex size-7 items-center justify-center rounded-full {{ $currentStep >= 2 ? 'bg-brand-700 text-white ring-4 ring-brand-100' : 'bg-slate-200 text-slate-500' }} text-xs font-bold transition">
                                                @if ($currentStep > 2)
                                                    <x-lucide-check class="size-4" aria-hidden="true" />
                                                @else
                                                    2
                                                @endif
                                            </div>
                                            <p class="mt-2 text-xs font-bold {{ $currentStep >= 2 ? 'text-slate-900' : 'text-slate-500' }}">Diproses</p>
                                            <p class="hidden text-xs text-slate-500 sm:block">Dicuci &amp; disetrika</p>
                                        </li>

                                        {{-- Step 3: Selesai --}}
                                        <li @if ($currentStep === 3) aria-current="step" @endif class="flex flex-col items-center text-center">
                                            <div class="flex size-7 items-center justify-center rounded-full {{ $currentStep >= 3 ? 'bg-emerald-600 text-white ring-4 ring-emerald-100' : 'bg-slate-200' }} text-xs font-bold transition">
                                                <span class="{{ $currentStep >= 3 ? '' : 'text-slate-500' }}">
                                                    @if ($currentStep >= 3)
                                                        <x-lucide-check class="size-4" aria-hidden="true" />
                                                    @else
                                                        3
                                                    @endif
                                                </span>
                                            </div>
                                            <p class="mt-2 text-xs font-bold {{ $currentStep >= 3 ? 'text-emerald-800' : 'text-slate-500' }}">Selesai</p>
                                            <p class="hidden text-xs {{ $currentStep >= 3 ? 'font-medium text-emerald-700' : 'text-slate-500' }} sm:block">Siap diambil</p>
                                        </li>
                                    </ol>
                                </div>
                            </div>

                            {{-- Footer Card: Layanan, Status Pembayaran & Tombol Detail --}}
                            <div class="flex flex-col gap-3 border-t border-slate-200/70 pt-3 text-sm sm:flex-row sm:items-center sm:justify-between">
                                <div class="text-slate-600">
                                    <span class="font-medium text-slate-800">Layanan:</span>
                                    <span class="font-semibold text-slate-900">
                                        {{ $trx->details->map(fn($d) => ($d->service->name ?? 'Layanan').' ('.number_format((float) ($d->weight ?? 0), 2, ',', '.').' kg)')->implode(', ') ?: 'Layanan Laundry' }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 sm:justify-end">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-slate-500">Status Pembayaran:</span>
                                        @if ($isPaidOff)
                                            <x-ui.badge tone="success" size="sm">
                                                Lunas
                                            </x-ui.badge>
                                        @else
                                            <x-ui.badge tone="warning" size="sm" class="font-mono tabular-nums">
                                                Sisa: Rp {{ number_format($remaining, 0, ',', '.') }}
                                            </x-ui.badge>
                                        @endif
                                    </div>

                                    <a
                                        href="{{ request()->fullUrlWithQuery(['selected' => $trx->transaction_code]) }}"
                                        class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-slate-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    >
                                        <span>Rincian Nota</span>
                                        <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($stats['active_count'] > 0 && method_exists($activeTransactions, 'hasPages') && $activeTransactions->hasPages())
                <div class="mt-5 border-t border-slate-100 pt-4">
                    {{ $activeTransactions->links() }}
                </div>
            @endif
        </section>

        {{-- Section Riwayat Transaksi Terbaru (5 Transaksi Terakhir) --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <div class="flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-slate-900">Riwayat Pesanan Terbaru</h2>
                    <p class="mt-1 text-sm text-slate-500">Menampilkan hingga 5 transaksi laundry terakhir Anda di CUCI.IN.</p>
                </div>
                <a
                    href="{{ route('customer.transactions.index') }}"
                    class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center gap-1 self-start whitespace-nowrap rounded py-1 text-sm font-semibold text-brand-700 transition hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:self-auto"
                >
                    <span>Lihat Semua Riwayat ({{ $stats['total_count'] }})</span>
                    <x-lucide-arrow-right class="size-4 shrink-0" aria-hidden="true" />
                </a>
            </div>

            @if ($recentTransactions->isEmpty())
                <div class="py-10 text-center">
                    <h3 class="text-sm font-semibold text-slate-900">Belum ada riwayat transaksi</h3>
                    <p class="mx-auto mt-1 max-w-md text-xs text-slate-500">
                        Belum ada pesanan laundry yang tercatat di akun ini. Anda juga bisa mengecek progres cucian lewat nomor nota fisik.
                    </p>
                    <div class="mt-4 flex justify-center">
                        <x-ui.button :href="route('transactions.lookup')" size="sm" variant="secondary">
                            <x-lucide-search class="size-3.5" aria-hidden="true" />
                            <span>Cek Kode Nota Fisik</span>
                        </x-ui.button>
                    </div>
                </div>
            @else
                <div class="mt-4 sm:grid sm:grid-cols-[minmax(0,1fr)_auto_auto_auto]">
                    @foreach ($recentTransactions as $transaction)
                        <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-2.5 border-b border-slate-100 px-2 py-3.5 transition last:border-b-0 hover:rounded-lg hover:bg-slate-50/70 sm:col-span-4 sm:grid-cols-subgrid sm:gap-x-5 sm:gap-y-0">
                            <div class="col-span-2 flex min-w-0 items-center gap-3 sm:col-span-1">
                                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                                    <x-lucide-receipt class="size-4.5" aria-hidden="true" />
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate font-mono text-sm font-semibold text-slate-900">{{ $transaction->transaction_code }}</p>
                                    <p class="font-mono text-xs text-slate-500">{{ $transaction->created_at->translatedFormat('d F Y, H:i') }}</p>
                                </div>
                            </div>

                            <div class="flex flex-col items-start sm:items-end sm:text-right">
                                <span class="font-mono text-sm font-semibold tabular-nums text-slate-900">Rp {{ number_format((float) $transaction->total_amount, 0, ',', '.') }}</span>
                                <div class="mt-1">
                                    <x-ui.payment-badge :status="$transaction->payment_status" size="sm" />
                                </div>
                            </div>

                            <div class="justify-self-end sm:justify-self-start">
                                <x-ui.status-badge :status="$transaction->status" size="sm" />
                            </div>

                            <div class="col-span-2 flex justify-end sm:col-span-1">
                                <a
                                    href="{{ request()->fullUrlWithQuery(['selected' => $transaction->transaction_code]) }}"
                                    class="inline-flex min-h-11 items-center gap-1 rounded-lg px-3 py-2 text-sm font-semibold text-brand-700 transition hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    aria-label="Lihat detail nota {{ $transaction->transaction_code }}"
                                >
                                    <span>Detail</span>
                                    <x-lucide-chevron-right class="size-4" aria-hidden="true" />
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @include('customer.transactions._detail-sheet', [
            'selectedTransaction' => $selectedTransaction ?? null,
            'returnTo' => 'dashboard',
        ])
    </div>
</x-layouts::app>
