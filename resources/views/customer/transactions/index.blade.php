<x-layouts::app title="Riwayat Transaksi">
    <div
        class="space-y-6"
        x-data="{
            sheetOpen: {{ $selectedTransaction ? 'true' : 'false' }},
            selectedTrxCode: @js($selectedTransaction?->transaction_code),
            copied: false,
            copyCode(code) {
                if (! code) {
                    return;
                }

                navigator.clipboard?.writeText(code);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            }
        }"
        x-init="$watch('sheetOpen', value => { if (! value && selectedTrxCode) window.location.href = '{{ request()->fullUrlWithQuery(['selected' => null]) }}'; })"
    >
        {{-- Header Halaman --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between print:hidden">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Riwayat Transaksi</h1>
                <p class="mt-2 text-sm text-slate-600">
                    Arsip riwayat transaksi laundry Anda beserta rincian nota, status pengerjaan, dan pelunasan.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                <x-ui.button :href="route('transactions.lookup')" variant="secondary" size="md" class="whitespace-nowrap">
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
        <search class="block rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 print:hidden">
            <form method="GET" action="{{ route('customer.transactions.index') }}" class="flex flex-wrap items-end gap-3">
                {{-- Input Pencarian --}}
                <div class="relative min-w-0 basis-72 grow">
                    <label for="search-trx" class="mb-1.5 block text-sm font-bold text-slate-700">
                        Cari Transaksi
                    </label>
                    <div class="relative">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                            <x-lucide-search class="size-4" aria-hidden="true" />
                        </div>
                        <input
                            id="search-trx"
                            type="search"
                            name="search"
                            value="{{ request('search') }}"
                            spellcheck="false"
                            autocomplete="off"
                            enterkeyhint="search"
                            placeholder="Cari kode transaksi, paket layanan..."
                            class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 pl-10 pr-4 text-base text-slate-900 placeholder:text-slate-500 transition focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                        />
                    </div>
                </div>

                {{-- Dropdown Filter & Tombol Aksi --}}
                <div class="grid w-full grid-cols-1 gap-2.5 sm:flex sm:w-auto sm:flex-wrap sm:items-end">
                    {{-- Filter Status Cucian --}}
                    <div class="w-full sm:w-auto">
                        <label for="status-cucian" class="mb-1.5 block text-sm font-bold text-slate-700">
                            Status Cucian
                        </label>
                        <select
                            id="status-cucian"
                            name="status_cucian"
                            class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-base text-slate-700 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:w-auto sm:text-sm cursor-pointer"
                        >
                            <option value="">Semua Status Cucian</option>
                            @foreach (['Diterima', 'Diproses', 'Selesai', 'Diambil', 'Dibatalkan'] as $status)
                                <option value="{{ $status }}" @selected(request('status_cucian') === $status)>
                                    {{ $status }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter Status Pembayaran --}}
                    <div class="w-full sm:w-auto">
                        <label for="status-pembayaran" class="mb-1.5 block text-sm font-bold text-slate-700">
                            Pembayaran
                        </label>
                        <select
                            id="status-pembayaran"
                            name="status_pembayaran"
                            class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-base text-slate-700 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:w-auto sm:text-sm cursor-pointer"
                        >
                            <option value="">Semua Pembayaran</option>
                            <option value="Lunas" @selected(request('status_pembayaran') === 'Lunas')>Lunas</option>
                            <option value="Belum Lunas" @selected(request('status_pembayaran') === 'Belum Lunas')>Belum Lunas</option>
                            <option value="Perlu Refund" @selected(request('status_pembayaran') === 'Perlu Refund')>Perlu Refund</option>
                            <option value="Dibatalkan" @selected(request('status_pembayaran') === 'Dibatalkan')>Dibatalkan</option>
                        </select>
                    </div>

                    {{-- Tombol Terapkan & Reset --}}
                    <div class="flex items-center gap-2">
                        <button
                            type="submit"
                            class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-xl bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:flex-initial cursor-pointer"
                        >
                            <x-lucide-search class="size-4 shrink-0" aria-hidden="true" />
                            <span>Terapkan</span>
                        </button>

                        <a
                            href="{{ route('customer.transactions.index') }}"
                            class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:flex-initial"
                            title="Reset semua filter pencarian"
                        >
                            <x-lucide-rotate-ccw class="size-4 shrink-0 text-slate-500" aria-hidden="true" />
                            <span>Reset</span>
                        </a>
                    </div>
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
                                                <p class="font-semibold text-slate-800 truncate" title="{{ $servicesText ?: 'Layanan Laundry' }}">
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
                                                title="Lihat Detail Nota"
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
            @php
                $hasActiveFilter = request()->filled('search') || request()->filled('status_cucian') || request()->filled('status_pembayaran');
            @endphp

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

        {{-- Slide-over Sheet: Detail Transaksi Cucian --}}
        @if ($selectedTransaction)
            @php
                $selPaid = $selectedTransaction->total_paid;
                $selRemaining = max(0.0, (float) $selectedTransaction->total_amount - $selPaid);
                $closeModalUrl = request()->fullUrlWithQuery(['selected' => null]);
                $latestPayment = $selectedTransaction->payments->whereIn('verification_status', \App\Models\Payment::PAID_STATUSES)->last();
                $selPendingAmount = $selectedTransaction->pending_verification_amount;
                $selSubmittable = $selectedTransaction->submittable_amount;
                $selCanUploadProof = ! $selectedTransaction->status->isTerminal() && $selSubmittable > 0;
                $proofErrorKeys = ['method', 'amount', 'proof_file'];
            @endphp

            <x-ui.sheet
                show="sheetOpen"
                maxWidth="xl"
                closeTitle="Tutup detail (Esc)"
            >
                <x-slot:header>
                    <div>
                        <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                            Detail Transaksi
                        </h2>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <p class="font-mono text-xs font-bold text-brand-700">
                                {{ $selectedTransaction->transaction_code }}
                            </p>
                            <button
                                type="button"
                                @click="copyCode(@js($selectedTransaction->transaction_code))"
                                class="inline-flex min-h-8 pointer-coarse:min-h-11 items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-slate-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                            >
                                <x-lucide-copy class="size-3.5 shrink-0" aria-hidden="true" />
                                <span x-text="copied ? 'Tersalin' : 'Salin kode'">Salin kode</span>
                            </button>
                            <span class="sr-only" role="status" aria-live="polite" x-text="copied ? 'Kode transaksi disalin ke papan klip.' : ''"></span>
                        </div>
                    </div>
                </x-slot:header>

                {{-- Isi Panel --}}
                <div class="space-y-5 text-xs sm:text-sm">
                    {{-- Info Transaksi --}}
                    <div class="grid grid-cols-1 gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 sm:grid-cols-2">
                        <div>
                            <p class="text-xs font-medium text-slate-500">Tanggal Masuk</p>
                            <p class="mt-0.5 font-semibold font-mono text-slate-800">
                                {{ $selectedTransaction->created_at->translatedFormat('d M Y, H:i') }} WIB
                            </p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-slate-500">Status Cucian</p>
                            <div class="mt-0.5">
                                <x-ui.status-badge :status="$selectedTransaction->status" size="sm" />
                            </div>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-slate-500">Estimasi Selesai</p>
                            <p class="mt-0.5 font-semibold font-mono text-slate-800">
                                {{ $selectedTransaction->estimated_completed_at ? $selectedTransaction->estimated_completed_at->translatedFormat('d M Y, H:i') . ' WIB' : 'Menunggu update' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-slate-500">Status Pembayaran</p>
                            <div class="mt-0.5">
                                <x-ui.payment-badge :status="$selectedTransaction->payment_status" size="sm" />
                            </div>
                        </div>
                    </div>

                    {{-- Tabel Rincian Layanan (transaction_details) --}}
                    <div>
                        <h3 id="detail-services-caption" class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-800">
                            Rincian Layanan
                        </h3>
                        <div
                            tabindex="0"
                            role="region"
                            aria-labelledby="detail-services-caption"
                            class="overflow-x-auto rounded-xl border border-slate-200/80 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
                        >
                            <table class="w-full text-left text-xs">
                                <caption class="sr-only">
                                    Rincian layanan untuk transaksi {{ $selectedTransaction->transaction_code }}
                                </caption>
                                <thead class="border-b border-slate-200 bg-slate-50 font-semibold text-slate-600">
                                    <tr>
                                        <th scope="col" class="py-2.5 px-3">Layanan</th>
                                        <th scope="col" class="py-2.5 px-3 text-center">Berat</th>
                                        <th scope="col" class="py-2.5 px-3 text-right">Harga/kg</th>
                                        <th scope="col" class="py-2.5 px-3 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-700">
                                    @forelse ($selectedTransaction->details as $item)
                                        <tr>
                                            <td class="py-2.5 px-3">
                                                <p class="font-semibold text-slate-800">{{ $item->service?->name ?? 'Layanan' }}</p>
                                                @if ($item->service?->description)
                                                    <p class="text-xs text-slate-500">{{ $item->service->description }}</p>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-center whitespace-nowrap font-mono tabular-nums">
                                                {{ number_format((float) $item->weight, 2, ',', '.') }} kg
                                            </td>
                                            <td class="py-2.5 px-3 text-right whitespace-nowrap font-mono tabular-nums">
                                                Rp {{ number_format($item->unit_price, 0, ',', '.') }}
                                            </td>
                                            <td class="py-2.5 px-3 text-right whitespace-nowrap font-semibold font-mono tabular-nums text-slate-900">
                                                Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="py-3 px-3 text-center text-slate-500">Tidak ada rincian item</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Rincian Tagihan & Pembayaran --}}
                    <div class="space-y-1.5 rounded-xl border border-slate-200/80 bg-slate-50/50 p-3.5 text-xs">
                        <div class="flex justify-between text-slate-600">
                            <span>Total Tagihan:</span>
                            <span class="font-bold font-mono tabular-nums text-slate-900">
                                Rp {{ number_format($selectedTransaction->total_amount, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>Sudah Dibayar:</span>
                            <span class="font-semibold font-mono tabular-nums text-brand-700">
                                Rp {{ number_format($selPaid, 0, ',', '.') }}
                                @if ($latestPayment)
                                    <span class="font-normal font-sans text-slate-500">({{ $latestPayment->method }})</span>
                                @endif
                            </span>
                        </div>
                        <div class="flex items-center justify-between border-t border-slate-200/80 pt-2 text-sm">
                            <span class="font-bold text-slate-800">Sisa Tagihan:</span>
                            <span class="font-extrabold font-mono tabular-nums {{ $selRemaining > 0 ? 'text-amber-800' : 'text-emerald-700' }}">
                                Rp {{ number_format($selRemaining, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    {{-- Riwayat Pembayaran & Status Verifikasi --}}
                    @if ($selectedTransaction->payments->isNotEmpty())
                        <div>
                            <h3 class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-800">
                                Riwayat Pembayaran
                            </h3>
                            <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200/80">
                                @foreach ($selectedTransaction->payments->sortByDesc('id') as $payment)
                                    <li class="flex items-start justify-between gap-3 px-3.5 py-2.5">
                                        <div class="min-w-0">
                                            <p class="font-bold font-mono tabular-nums text-slate-900">
                                                <x-ui.money :value="$payment->amount" />
                                            </p>
                                            <p class="text-xs text-slate-500">
                                                {{ $payment->paid_at?->translatedFormat('d M Y, H:i') }} &middot; {{ $payment->method }} &middot; {{ $payment->payment_type }}
                                            </p>
                                            @if ($payment->proof_file)
                                                <a
                                                    href="{{ route('customer.payments.proof', $payment) }}"
                                                    target="_blank"
                                                    rel="noopener"
                                                    class="mt-1 inline-flex items-center gap-1 rounded text-xs font-semibold text-brand-700 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                                >
                                                    <x-lucide-image class="size-3.5" aria-hidden="true" />
                                                    <span>Lihat bukti</span>
                                                </a>
                                            @endif
                                            @if ($payment->verification_status === 'Ditolak' && $payment->verification_notes)
                                                <p class="mt-1 text-xs text-rose-700">
                                                    <span class="font-semibold">Alasan ditolak:</span> {{ $payment->verification_notes }}
                                                </p>
                                            @endif
                                        </div>
                                        <x-ui.verification-badge :status="$payment->verification_status" size="sm" class="shrink-0" />
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($selPendingAmount > 0)
                        <x-ui.alert variant="warning">
                            Bukti pembayaran <span class="font-bold font-mono">Rp {{ number_format($selPendingAmount, 0, ',', '.') }}</span> lagi dicek kasir. Status tagihan akan berubah setelah disetujui.
                        </x-ui.alert>
                    @endif

                    {{-- Formulir Unggah Bukti Transfer / QRIS --}}
                    @if ($selCanUploadProof)
                        <form
                            method="POST"
                            action="{{ route('customer.transactions.payment-proofs.store', $selectedTransaction) }}"
                            enctype="multipart/form-data"
                            class="space-y-3 rounded-xl border border-brand-200/80 bg-brand-50/40 p-4"
                            x-data="{
                                method: @js(old('method', 'Transfer')),
                                amount: @js(old('amount', $selSubmittable)),
                                maxAmount: {{ $selSubmittable }},
                                previewUrl: null,
                                fileName: '',
                                fileError: '',
                                submitting: false,
                                allowedTypes: ['image/jpeg', 'image/png', 'image/webp'],
                                maxBytes: 5 * 1024 * 1024,
                                pickFile(event) {
                                    const file = event.target.files[0] ?? null;
                                    this.fileError = '';
                                    this.fileName = '';
                                    if (this.previewUrl) {
                                        URL.revokeObjectURL(this.previewUrl);
                                        this.previewUrl = null;
                                    }
                                    if (! file) {
                                        return;
                                    }
                                    if (! this.allowedTypes.includes(file.type)) {
                                        this.fileError = 'Format bukti hanya JPG, PNG, atau WEBP.';
                                        event.target.value = '';
                                        return;
                                    }
                                    if (file.size > this.maxBytes) {
                                        this.fileError = 'Ukuran bukti maksimal 5 MB.';
                                        event.target.value = '';
                                        return;
                                    }
                                    this.fileName = file.name;
                                    this.previewUrl = URL.createObjectURL(file);
                                },
                                get canSubmit() {
                                    const value = Number(this.amount) || 0;
                                    return ! this.submitting && this.previewUrl !== null && value > 0 && value <= this.maxAmount;
                                },
                            }"
                            @submit="if (! canSubmit) { $event.preventDefault(); return; } submitting = true"
                        >
                            @csrf

                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                                    Sudah Transfer / Bayar QRIS?
                                </h3>
                                <p class="mt-0.5 text-xs text-slate-600">
                                    Unggah bukti pembayaran Anda agar kasir dapat mengecek dan mengonfirmasi tagihan.
                                </p>
                            </div>

                            @if ($errors->hasAny($proofErrorKeys))
                                <div id="proof-form-error" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700" role="alert">
                                    {{ $errors->first('proof_file') ?: ($errors->first('amount') ?: $errors->first('method')) }}
                                </div>
                            @endif

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="proof-method" class="mb-1 block text-xs font-bold text-slate-700">Metode</label>
                                    <select
                                        id="proof-method"
                                        name="method"
                                        x-model="method"
                                        required
                                        @error('method') aria-invalid="true" aria-describedby="proof-form-error" @enderror
                                        class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-base text-slate-800 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                    >
                                        <option value="Transfer">Transfer Bank</option>
                                        <option value="QRIS">QRIS</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="proof-amount" class="mb-1 block text-xs font-bold text-slate-700">Nominal (Rp)</label>
                                    <input
                                        id="proof-amount"
                                        type="number"
                                        name="amount"
                                        x-model="amount"
                                        min="100"
                                        max="{{ $selSubmittable }}"
                                        inputmode="numeric"
                                        required
                                        aria-describedby="proof-amount-help @error('amount') proof-form-error @enderror"
                                        @error('amount') aria-invalid="true" @enderror
                                        class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-base font-bold font-mono tabular-nums text-slate-900 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                    />
                                </div>
                            </div>
                            <p id="proof-amount-help" class="text-xs text-slate-500 font-mono tabular-nums">
                                Maksimal yang bisa diajukan: Rp {{ number_format($selSubmittable, 0, ',', '.') }}
                            </p>

                            <div>
                                <label for="proof-file" class="mb-1 block text-xs font-bold text-slate-700">Foto Bukti Pembayaran</label>
                                <input
                                    id="proof-file"
                                    type="file"
                                    name="proof_file"
                                    accept="image/jpeg,image/png,image/webp"
                                    required
                                    aria-describedby="proof-file-help proof-file-error @error('proof_file') proof-form-error @enderror"
                                    x-bind:aria-invalid="fileError ? 'true' : @js($errors->has('proof_file') ? 'true' : 'false')"
                                    @change="pickFile($event)"
                                    class="block w-full rounded-xl border border-slate-200 bg-white p-1.5 text-xs text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 file:mr-3 file:min-h-9 pointer-coarse:file:min-h-11 file:rounded-lg file:border-0 file:bg-brand-700 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-brand-800 file:cursor-pointer"
                                />
                                <p id="proof-file-help" class="mt-1 text-xs text-slate-500">JPG, PNG, atau WEBP, maksimal 5 MB.</p>
                                <p id="proof-file-error" x-show="fileError" x-text="fileError" x-cloak class="mt-1 text-xs font-semibold text-rose-700" role="alert"></p>
                            </div>

                            <template x-if="previewUrl">
                                <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                                    <img :src="previewUrl" :alt="'Pratinjau ' + fileName" class="max-h-56 w-full object-contain" />
                                </div>
                            </template>

                            <button
                                type="submit"
                                x-bind:disabled="! canSubmit"
                                class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:pointer-events-none disabled:opacity-50 cursor-pointer"
                            >
                                <x-lucide-upload class="size-4 shrink-0" aria-hidden="true" />
                                <span x-text="submitting ? 'Mengirim...' : 'Kirim Bukti Pembayaran'">Kirim Bukti Pembayaran</span>
                            </button>
                        </form>
                    @endif
                </div>

                {{-- Footer Drawer --}}
                <x-slot:footer>
                    @if ($selectedTransaction->status !== \App\Enums\TransactionStatus::Dibatalkan)
                        <a
                            href="{{ route('customer.complaints.create', ['transaction_code' => $selectedTransaction->transaction_code]) }}"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50/70 px-3.5 py-2 text-xs sm:text-sm font-semibold text-rose-700 transition hover:bg-rose-100 hover:text-rose-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600"
                        >
                            <x-lucide-alert-triangle class="size-4 shrink-0 text-rose-600" aria-hidden="true" />
                            <span>Laporkan Masalah</span>
                        </a>
                    @else
                        <div></div>
                    @endif

                    <a
                        href="{{ $closeModalUrl }}"
                        @click.prevent="sheetOpen = false"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl bg-slate-100 px-4 py-2 text-xs sm:text-sm font-semibold text-slate-700 transition hover:bg-slate-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                    >
                        Tutup
                    </a>
                </x-slot:footer>
            </x-ui.sheet>
        @endif
    </div>
</x-layouts::app>
