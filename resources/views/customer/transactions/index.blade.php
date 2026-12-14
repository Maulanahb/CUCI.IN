<x-layouts::app title="Riwayat Transaksi">
    <div class="space-y-6">
        {{-- Header Halaman --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between print:hidden">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Riwayat Transaksi</h1>
                <p class="mt-2 text-sm text-slate-600">
                    Arsip riwayat transaksi laundry Anda beserta rincian nota, status pengerjaan, dan pelunasan.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                <x-ui.button :href="route('transactions.lookup')" variant="soft" size="md" class="whitespace-nowrap">
                    <x-lucide-search class="size-4 shrink-0" aria-hidden="true" />
                    <span>Lacak Kode Nota</span>
                </x-ui.button>
            </div>
        </div>

        @if ($customer === null && auth()->user()?->google_id)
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

        {{-- 4 Kartu Statistik Ringkasan Monolitik --}}
        <section aria-label="Ringkasan transaksi" class="grid grid-cols-2 overflow-hidden rounded-2xl border border-slate-200 bg-white lg:grid-cols-4 print:hidden">
            {{-- Kartu 1: Total Transaksi --}}
            <div class="border-b border-r border-slate-200 p-4 sm:p-5 lg:border-b-0 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Total riwayat</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900 sm:mt-4 sm:text-3xl">
                    {{ $stats['total_transactions'] }}
                </p>
                <p class="mt-2 text-xs text-slate-500">Seluruh nota terdaftar</p>
            </div>

            {{-- Kartu 2: Cucian Berjalan --}}
            <div class="border-b border-slate-200 p-4 sm:p-5 lg:border-b-0 lg:border-r lg:p-6">
                <p class="text-sm font-medium text-slate-600">Cucian berjalan</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-brand-700 sm:mt-4 sm:text-3xl">
                    {{ $stats['active_orders'] }}
                </p>
                <p class="mt-2 text-xs text-slate-500">Sedang dikerjakan di outlet</p>
            </div>

            {{-- Kartu 3: Menunggu Pelunasan --}}
            <div class="border-r border-slate-200 p-4 sm:p-5 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Menunggu pelunasan</p>
                <p class="mt-3 text-xl font-semibold tracking-tight tabular-nums {{ $stats['unpaid_amount'] > 0 ? 'text-amber-800' : 'text-slate-900' }} sm:mt-4 sm:text-2xl xl:text-3xl">
                    <x-ui.money :value="$stats['unpaid_amount']" />
                </p>
                <p class="mt-2 text-xs text-slate-500">
                    {{ $stats['unpaid_amount'] > 0 ? 'Dapat dilunasi saat pengambilan' : 'Semua tagihan lunas' }}
                </p>
            </div>

            {{-- Kartu 4: Total Pengeluaran --}}
            <div class="p-4 sm:p-5 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Total pengeluaran</p>
                <p class="mt-3 text-xl font-semibold tracking-tight tabular-nums text-slate-900 sm:mt-4 sm:text-2xl xl:text-3xl">
                    <x-ui.money :value="$stats['total_spent']" />
                </p>
                <p class="mt-2 text-xs text-slate-500">Akumulasi seluruh transaksi</p>
            </div>
        </section>

        {{-- Bar Pencarian & Filter --}}
        @php
            $hasActiveFilter = request()->filled('search') || request()->filled('status_cucian') || request()->filled('status_pembayaran');
        @endphp
        <search class="@container block rounded-2xl border border-slate-200 bg-white p-3 print:hidden">
            <form method="GET" action="{{ route('customer.transactions.index') }}" class="flex flex-wrap items-center gap-2.5" novalidate>
                <select
                    id="status-cucian"
                    aria-label="Status Cucian"
                    name="status_cucian"
                    @change="$el.form.requestSubmit()"
                    class="h-10 pointer-coarse:h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-slate-50/70 px-3 text-sm text-slate-800 transition-colors hover:border-slate-300 hover:bg-white focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:w-auto"
                >
                    <option value="">Semua Status Cucian</option>
                    @foreach (['Diterima', 'Diproses', 'Selesai', 'Diambil', 'Dibatalkan'] as $status)
                        <option value="{{ $status }}" @selected(request('status_cucian') === $status)>
                            {{ $status }}
                        </option>
                    @endforeach
                </select>
                <select
                    id="status-pembayaran"
                    aria-label="Status Pembayaran"
                    name="status_pembayaran"
                    @change="$el.form.requestSubmit()"
                    class="h-10 pointer-coarse:h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-slate-50/70 px-3 text-sm text-slate-800 transition-colors hover:border-slate-300 hover:bg-white focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:w-auto"
                >
                    <option value="">Semua Pembayaran</option>
                    <option value="Lunas" @selected(request('status_pembayaran') === 'Lunas')>Lunas</option>
                    <option value="Belum Lunas" @selected(request('status_pembayaran') === 'Belum Lunas')>Belum Lunas</option>
                    <option value="Perlu Refund" @selected(request('status_pembayaran') === 'Perlu Refund')>Perlu Refund</option>
                    <option value="Dibatalkan" @selected(request('status_pembayaran') === 'Dibatalkan')>Dibatalkan</option>
                </select>
                <div class="flex min-w-0 flex-[1_1_20rem] items-center gap-2">
                    <div class="relative min-w-0 flex-1">
                        <label for="search-trx" class="sr-only">Cari transaksi</label>
                        <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                        <input
                            id="search-trx"
                            type="search"
                            name="search"
                            value="{{ request('search') }}"
                            spellcheck="false"
                            autocomplete="off"
                            enterkeyhint="search"
                            placeholder="Cari kode transaksi, paket layanan..."
                            class="h-10 pointer-coarse:h-11 w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50/70 pl-9 pr-3 text-sm text-slate-800 transition-colors placeholder:text-slate-500 hover:border-slate-300 hover:bg-white focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                        />
                    </div>
                    <x-ui.button type="submit" size="md" class="h-10! pointer-coarse:h-11! shrink-0 px-3.5!">
                        <x-lucide-search class="size-4 shrink-0" aria-hidden="true" />
                        <span>Cari</span>
                    </x-ui.button>
                    @if ($hasActiveFilter)
                        <x-ui.button :href="route('customer.transactions.index')" variant="secondary" size="md" class="h-10! pointer-coarse:h-11! shrink-0 px-3!" data-tooltip="Reset semua filter">
                            <x-lucide-rotate-ccw class="size-4 shrink-0" aria-hidden="true" />
                            <span class="sr-only @5xl:not-sr-only">Reset</span>
                        </x-ui.button>
                    @endif
                </div>
            </form>
        </search>

        {{-- Konten Utama: Tabel Transaksi --}}
        @if ($paginatedTransactions->isNotEmpty())
            <div class="space-y-4 print:hidden">
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div
                        tabindex="0"
                        role="region"
                        aria-labelledby="customer-transactions-caption"
                        class="hidden overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 xl:block"
                    >
                        <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                            <caption id="customer-transactions-caption" class="sr-only">
                                Daftar riwayat transaksi laundry Anda
                            </caption>
                            <thead class="border-b border-slate-200 bg-slate-50/70 text-xs font-bold uppercase tracking-wider text-slate-600">
                                <tr>
                                    <th scope="col" class="py-3 px-4">Kode Transaksi</th>
                                    <th scope="col" class="py-3 px-4">Tanggal Masuk</th>
                                    <th scope="col" class="py-3 px-4">Layanan</th>
                                    <th scope="col" class="py-3 px-4">Total Tagihan</th>
                                    <th scope="col" class="py-3 px-4">Status Pembayaran</th>
                                    <th scope="col" class="py-3 px-4">Status Cucian</th>
                                    <th scope="col" class="py-3 px-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($paginatedTransactions as $trx)
                                    @php
                                        $statusVal = $trx->status instanceof \App\Enums\TransactionStatus ? $trx->status->value : (string) $trx->status;
                                        $paidAmount = $trx->total_paid;
                                        $remainingAmount = max(0.0, (float) $trx->total_amount - $paidAmount);
                                        $isPaidOff = $remainingAmount <= 0.001;
                                        $hasDp = ! $isPaidOff && $paidAmount > 0;
                                        $servicesText = $trx->details->map(fn ($d) => $d->service?->name)->filter()->join(', ');
                                        $totalWeight = $trx->details->sum('weight');
                                        $isSelected = $selectedTransaction && $selectedTransaction->id === $trx->id;
                                        $detailUrl = request()->fullUrlWithQuery(['selected' => $trx->transaction_code]);
                                    @endphp
                                    <tr class="transition hover:bg-brand-50/40 {{ $isSelected ? 'bg-brand-50/70 font-medium' : '' }}">
                                        {{-- Kode Transaksi --}}
                                        <td class="py-3.5 px-4 whitespace-nowrap font-bold font-mono text-brand-700">
                                            <a
                                                href="{{ $detailUrl }}"
                                                class="inline-flex items-center gap-1.5 rounded underline-offset-4 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                            >
                                                @if (in_array($statusVal, ['Diterima', 'Diproses', 'Selesai'], true))
                                                    <span class="size-2 shrink-0 rounded-full bg-emerald-500 ring-2 ring-emerald-200" aria-hidden="true"></span>
                                                @endif
                                                <span>{{ $trx->transaction_code }}</span>
                                            </a>
                                        </td>

                                        {{-- Tanggal Masuk --}}
                                        <td class="py-3.5 px-4 whitespace-nowrap text-xs font-mono text-slate-600">
                                            {{ $trx->created_at->translatedFormat('d M Y, H:i') }} WIB
                                        </td>

                                        {{-- Layanan --}}
                                        <td class="py-3.5 px-4">
                                            <div class="max-w-[220px]">
                                                <p class="font-semibold text-slate-800 truncate" data-tooltip="{{ $servicesText ?: 'Layanan Laundry' }}">
                                                    {{ $servicesText ?: 'Layanan Laundry' }}
                                                </p>
                                                @if ($totalWeight > 0)
                                                    <p class="text-xs font-mono text-slate-500">
                                                        Berat {{ number_format((float) $totalWeight, 2, ',', '.') }} kg
                                                    </p>
                                                @endif
                                            </div>
                                        </td>

                                        {{-- Total Tagihan & Dibayar --}}
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <p class="font-bold font-mono tabular-nums text-slate-900">
                                                Rp {{ number_format($trx->total_amount, 0, ',', '.') }}
                                            </p>
                                            @if ($paidAmount > 0)
                                                <p class="text-xs text-slate-500 font-mono tabular-nums">
                                                    Dibayar: <span class="font-semibold text-brand-700">Rp {{ number_format($paidAmount, 0, ',', '.') }}</span>
                                                    @if ($hasDp)
                                                        <span class="text-amber-700 font-sans font-medium">(DP Kasir)</span>
                                                    @endif
                                                </p>
                                            @endif
                                        </td>

                                        {{-- Status Pembayaran --}}
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <x-ui.payment-badge :status="$trx->payment_status" size="sm" />
                                        </td>

                                        {{-- Status Cucian --}}
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <x-ui.status-badge :status="$trx->status" size="sm" />
                                        </td>

                                        {{-- Aksi --}}
                                        <td class="py-3.5 px-4 whitespace-nowrap text-center">
                                            <a
                                                href="{{ $detailUrl }}"
                                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-slate-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                                data-tooltip="Lihat Detail Nota"
                                                aria-label="Lihat detail nota {{ $trx->transaction_code }}"
                                            >
                                                <x-lucide-eye class="size-4 shrink-0" aria-hidden="true" />
                                                <span>Detail</span>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Kartu Mobile & Tablet (xl:hidden) --}}
                    <div class="divide-y divide-slate-100 xl:hidden">
                        @foreach ($paginatedTransactions as $trx)
                            @php
                                $paidAmount = $trx->total_paid;
                                $remainingAmount = max(0.0, (float) $trx->total_amount - $paidAmount);
                                $isPaidOff = $remainingAmount <= 0.001;
                                $hasDp = ! $isPaidOff && $paidAmount > 0;
                                $servicesText = $trx->details->map(fn ($d) => $d->service?->name)->filter()->join(', ');
                                $totalWeight = $trx->details->sum('weight');
                                $isSelected = $selectedTransaction && $selectedTransaction->id === $trx->id;
                            @endphp

                            <a
                                href="{{ request()->fullUrlWithQuery(['selected' => $trx->transaction_code]) }}"
                                class="block p-4 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 {{ $isSelected ? 'bg-brand-50/60' : '' }}"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-bold font-mono text-brand-700 tabular-nums">{{ $trx->transaction_code }}</p>
                                        <p class="mt-0.5 text-xs font-mono text-slate-500">
                                            {{ $trx->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                        </p>
                                    </div>

                                    <x-ui.status-badge :status="$trx->status" size="sm" />
                                </div>

                                <div class="mt-3 flex items-end justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-slate-800">
                                            {{ $servicesText ?: 'Layanan Laundry' }}
                                        </p>
                                        <p class="text-xs font-mono text-slate-500">
                                            {{ number_format((float) $totalWeight, 2, ',', '.') }} kg &middot; {{ $trx->details->count() }} layanan
                                        </p>
                                    </div>

                                    <div class="shrink-0 text-right">
                                        <p class="text-sm font-bold font-mono text-slate-900">
                                            <x-ui.money :value="$trx->total_amount" />
                                        </p>
                                        <x-ui.payment-badge :status="$trx->payment_status" size="sm" class="mt-1" />
                                    </div>
                                </div>

                                <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-3">
                                    <span class="text-xs text-slate-600">
                                        @if ($paidAmount > 0)
                                            Dibayar <x-ui.money :value="$paidAmount" class="font-medium font-mono text-slate-700" />
                                        @else
                                            Belum ada pembayaran
                                        @endif
                                    </span>

                                    <span class="flex items-center gap-1 text-xs font-semibold text-brand-700">
                                        <span>Lihat detail</span>
                                        <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    {{-- Pagination --}}
                    <div class="border-t border-slate-100 px-4 py-3 sm:px-6">
                        {{ $paginatedTransactions->links() }}
                    </div>
                </div>
            </div>
        @else
            {{-- Tampilan Kosong (Empty State) --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center sm:p-12">
                @if ($hasActiveFilter)
                    <div class="mx-auto flex size-14 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-slate-600">
                        <x-lucide-search class="size-7" aria-hidden="true" />
                    </div>
                    <h2 class="mt-4 text-base font-bold text-slate-900 sm:text-lg">Tidak Ada Transaksi yang Cocok</h2>
                    <p class="mx-auto mt-1.5 max-w-md text-xs text-slate-600 sm:text-sm">
                        Tidak ditemukan riwayat transaksi yang sesuai dengan kata kunci atau filter yang Anda pilih.
                    </p>
                    <div class="mt-5">
                        <a
                            href="{{ route('customer.transactions.index') }}"
                            class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            <x-lucide-rotate-ccw class="size-4 shrink-0" aria-hidden="true" />
                            <span>Reset Filter Pencarian</span>
                        </a>
                    </div>
                @else
                    <div class="mx-auto flex size-14 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">
                        <x-lucide-receipt class="size-7" aria-hidden="true" />
                    </div>
                    <h2 class="mt-4 text-base font-bold text-slate-900 sm:text-lg">Belum Ada Transaksi</h2>
                    <p class="mx-auto mt-1.5 max-w-md text-xs text-slate-600 sm:text-sm">
                        Riwayat transaksi Anda akan tampil di sini. Jika Anda pernah mencuci di outlet sebelum membuat akun, lacak nota fisik dengan kode transaksi Anda.
                    </p>
                    <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5">
                        <x-ui.button :href="route('transactions.lookup')" size="md">
                            <x-lucide-search class="size-4" aria-hidden="true" />
                            <span>Lacak Kode Nota Fisik</span>
                        </x-ui.button>

                        @if ($customer === null && auth()->user()?->google_id)
                            <x-ui.button :href="route('auth.google.complete-profile')" variant="secondary" size="md">
                                Lengkapi Nomor WhatsApp
                            </x-ui.button>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        @include('customer.transactions._detail-sheet', [
            'selectedTransaction' => $selectedTransaction,
            'returnTo' => 'transactions',
        ])
    </div>
</x-layouts::app>
