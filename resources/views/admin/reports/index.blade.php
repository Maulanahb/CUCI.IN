<x-layouts::app title="Laporan Operasional & Keuangan">
    <div class="space-y-6">
        {{-- Header & Aksi Ekspor --}}
        <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            <div>
                <nav aria-label="Breadcrumb" class="mb-2 text-xs font-medium text-slate-500">
                    <ol class="flex flex-wrap items-center gap-1.5">
                        <li><span class="font-semibold text-brand-700">CUCI.IN</span></li>
                        <li aria-hidden="true">/</li>
                        <li>
                            <a
                                href="{{ route('admin.dashboard') }}"
                                class="rounded transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                            >
                                Dashboard
                            </a>
                        </li>
                        <li aria-hidden="true">/</li>
                        <li>
                            <span class="font-semibold text-slate-700" aria-current="page">Laporan Operasional</span>
                        </li>
                    </ol>
                </nav>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Laporan Operasional &amp; Keuangan
                </h1>
                <p class="mt-1.5 text-sm text-slate-600">
                    Rekapitulasi performa transaksi, omzet kasir, piutang, dan unduh dokumen siap cetak.
                </p>
            </div>

            {{-- Kelompok Tombol Ekspor Multi-Format --}}
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a
                    href="{{ route('admin.reports.export.pdf', request()->query()) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    id="btn-export-pdf"
                    class="inline-flex min-h-10 pointer-coarse:min-h-11 items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700 transition hover:border-rose-300 hover:bg-rose-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm"
                    title="Cetak atau Unduh Dokumen Ringkasan PDF (DomPDF)"
                >
                    <x-lucide-file-text class="size-4 shrink-0 text-rose-700" aria-hidden="true" />
                    <span>Cetak PDF</span>
                </a>

                <a
                    href="{{ route('admin.reports.export.excel', request()->query()) }}"
                    id="btn-export-excel"
                    class="inline-flex min-h-10 pointer-coarse:min-h-11 items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-700 transition hover:border-emerald-300 hover:bg-emerald-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm"
                    title="Unduh Rekap Spreadsheet Excel (.xls)"
                >
                    <x-lucide-file-spreadsheet class="size-4 shrink-0 text-emerald-700" aria-hidden="true" />
                    <span>Ekspor Excel (.xls)</span>
                </a>

                <a
                    href="{{ route('admin.reports.export.csv', request()->query()) }}"
                    id="btn-export-csv"
                    class="inline-flex min-h-10 pointer-coarse:min-h-11 items-center gap-2 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-2 text-xs font-semibold text-brand-700 transition hover:border-brand-300 hover:bg-brand-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm"
                    title="Aliran CSV cepat hemat memori untuk dataset besar"
                >
                    <x-lucide-download class="size-4 shrink-0 text-brand-700" aria-hidden="true" />
                    <span>CSV Streaming</span>
                </a>
            </div>
        </div>

        {{-- Strip KPI Ringkasan Kinerja --}}
        <section aria-label="Ringkasan kinerja keuangan" class="grid grid-cols-1 overflow-hidden rounded-2xl border border-slate-200 bg-white sm:grid-cols-2 xl:grid-cols-4">
            <div class="border-b border-slate-200 p-4 sm:border-r sm:p-5 xl:border-b-0 xl:p-6">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-medium text-slate-600">Omzet Masuk</p>
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                        <x-lucide-banknote class="size-4" aria-hidden="true" />
                    </span>
                </div>
                <p class="mt-3 font-mono text-2xl font-bold tracking-tight tabular-nums text-emerald-700 sm:text-3xl">
                    Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-slate-500">Pembayaran lunas &amp; terverifikasi</p>
            </div>

            <div class="border-b border-slate-200 p-4 sm:p-5 xl:border-b-0 xl:border-r xl:p-6">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-medium text-slate-600">Nilai Tagihan Bruto</p>
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                        <x-lucide-receipt class="size-4" aria-hidden="true" />
                    </span>
                </div>
                <p class="mt-3 font-mono text-2xl font-bold tracking-tight tabular-nums text-slate-900 sm:text-3xl">
                    Rp {{ number_format($summary['total_billed'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-slate-500">
                    Akumulasi {{ number_format($summary['total_transactions'], 0, ',', '.') }} transaksi
                </p>
            </div>

            <div class="border-b border-slate-200 p-4 sm:border-b-0 sm:border-r sm:p-5 xl:p-6">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-medium text-slate-600">Piutang Berjalan</p>
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-800">
                        <x-lucide-alert-triangle class="size-4" aria-hidden="true" />
                    </span>
                </div>
                <p class="mt-3 font-mono text-2xl font-bold tracking-tight tabular-nums text-amber-800 sm:text-3xl">
                    Rp {{ number_format($summary['total_receivables'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-slate-500">Sisa belum lunas / menunggu kasir</p>
            </div>

            <div class="p-4 sm:p-5 xl:p-6">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-medium text-slate-600">Rerata Per Nota</p>
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-700">
                        <x-lucide-trending-up class="size-4" aria-hidden="true" />
                    </span>
                </div>
                <p class="mt-3 font-mono text-2xl font-bold tracking-tight tabular-nums text-slate-900 sm:text-3xl">
                    Rp {{ number_format($summary['average_ticket'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-slate-500">Rerata nilai per pesanan cucian</p>
            </div>
        </section>

        {{-- Panel Filter Lanjutan --}}
        <search
            class="block rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
            x-data="{
                activePreset: null,
                rangeFor(type) {
                    const now = new Date();
                    const pad = (n) => String(n).padStart(2, '0');
                    const fmt = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;

                    let start = new Date();
                    let end = new Date();

                    if (type === 'today') {
                        // hari ini
                    } else if (type === '7days') {
                        start.setDate(now.getDate() - 6);
                    } else if (type === 'this_month') {
                        start = new Date(now.getFullYear(), now.getMonth(), 1);
                    } else if (type === 'last_month') {
                        start = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                        end = new Date(now.getFullYear(), now.getMonth(), 0);
                    }

                    return { start: fmt(start), end: fmt(end) };
                },
                detectPreset() {
                    const s = document.getElementById('input_start_date')?.value;
                    const e = document.getElementById('input_end_date')?.value;
                    this.activePreset = ['today', '7days', 'this_month', 'last_month'].find((t) => {
                        const r = this.rangeFor(t);
                        return r.start === s && r.end === e;
                    }) ?? null;
                },
                setDateRange(type) {
                    const r = this.rangeFor(type);
                    document.getElementById('input_start_date').value = r.start;
                    document.getElementById('input_end_date').value = r.end;
                    this.activePreset = type;
                }
            }"
            x-init="detectPreset()"
        >
            <form method="GET" action="{{ route('admin.reports.index') }}" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 xl:grid-cols-5">
                    {{-- Rentang Tanggal --}}
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:col-span-2">
                        <div>
                            <label for="input_start_date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                                Dari Tanggal
                            </label>
                            <input
                                type="date"
                                id="input_start_date"
                                name="start_date"
                                value="{{ $filters['start_date']->format('Y-m-d') }}"
                                @change="detectPreset()"
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-base text-slate-900 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            >
                        </div>
                        <div>
                            <label for="input_end_date" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                                Sampai Tanggal
                            </label>
                            <input
                                type="date"
                                id="input_end_date"
                                name="end_date"
                                value="{{ $filters['end_date']->format('Y-m-d') }}"
                                @change="detectPreset()"
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-base text-slate-900 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            >
                        </div>
                    </div>

                    {{-- Status Cucian, Status Bayar & Pencarian --}}
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 xl:col-span-3">
                        <div>
                            <label for="filter_status" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                                Status Cucian
                            </label>
                            <select
                                id="filter_status"
                                name="status"
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-3.5 pr-8 text-base text-slate-900 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            >
                                <option value="all">Semua Status</option>
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                                        {{ $status->value }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="filter_payment" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                                Status Bayar
                            </label>
                            <select
                                id="filter_payment"
                                name="payment_status"
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-3.5 pr-8 text-base text-slate-900 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            >
                                <option value="all">Semua Status</option>
                                <option value="Lunas" @selected($filters['payment_status'] === 'Lunas')>Lunas</option>
                                <option value="DP" @selected($filters['payment_status'] === 'DP')>DP (Sebagian)</option>
                                <option value="Belum Bayar" @selected($filters['payment_status'] === 'Belum Bayar')>Belum Bayar</option>
                                <option value="Perlu Refund" @selected($filters['payment_status'] === 'Perlu Refund')>Perlu Refund</option>
                                <option value="Dibatalkan" @selected($filters['payment_status'] === 'Dibatalkan')>Dibatalkan</option>
                            </select>
                        </div>

                        <div>
                            <label for="filter_search" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-600">
                                Cari Nota / Nama
                            </label>
                            <input
                                type="search"
                                id="filter_search"
                                name="search"
                                value="{{ $filters['search'] }}"
                                spellcheck="false"
                                autocomplete="off"
                                enterkeyhint="search"
                                placeholder="TRX-XXXX / Nama..."
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-base text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            >
                        </div>
                    </div>
                </div>

                {{-- Preset Rentang & Tombol Terapkan --}}
                <div class="flex flex-col gap-3 border-t border-slate-100 pt-3.5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="mr-1 font-medium text-slate-500">Preset Rentang:</span>
                        <button
                            type="button"
                            @click="setDateRange('today')"
                            :class="activePreset === 'today' ? 'border-brand-200 bg-brand-50/70 font-semibold text-brand-700 hover:bg-brand-100' : 'border-slate-200 bg-slate-50 font-medium text-slate-700 hover:bg-slate-100'"
                            class="inline-flex min-h-9 pointer-coarse:min-h-11 cursor-pointer items-center rounded-lg border px-2.5 py-1 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            Hari Ini
                        </button>
                        <button
                            type="button"
                            @click="setDateRange('7days')"
                            :class="activePreset === '7days' ? 'border-brand-200 bg-brand-50/70 font-semibold text-brand-700 hover:bg-brand-100' : 'border-slate-200 bg-slate-50 font-medium text-slate-700 hover:bg-slate-100'"
                            class="inline-flex min-h-9 pointer-coarse:min-h-11 cursor-pointer items-center rounded-lg border px-2.5 py-1 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            7 Hari Terakhir
                        </button>
                        <button
                            type="button"
                            @click="setDateRange('this_month')"
                            :class="activePreset === 'this_month' ? 'border-brand-200 bg-brand-50/70 font-semibold text-brand-700 hover:bg-brand-100' : 'border-slate-200 bg-slate-50 font-medium text-slate-700 hover:bg-slate-100'"
                            class="inline-flex min-h-9 pointer-coarse:min-h-11 cursor-pointer items-center rounded-lg border px-2.5 py-1 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            Bulan Ini
                        </button>
                        <button
                            type="button"
                            @click="setDateRange('last_month')"
                            :class="activePreset === 'last_month' ? 'border-brand-200 bg-brand-50/70 font-semibold text-brand-700 hover:bg-brand-100' : 'border-slate-200 bg-slate-50 font-medium text-slate-700 hover:bg-slate-100'"
                            class="inline-flex min-h-9 pointer-coarse:min-h-11 cursor-pointer items-center rounded-lg border px-2.5 py-1 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            Bulan Lalu
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <x-ui.button :href="route('admin.reports.index')" variant="secondary" size="md" class="flex-1 whitespace-nowrap sm:flex-initial">
                            Reset
                        </x-ui.button>
                        <x-ui.button type="submit" id="btn-apply-filter" size="md" class="flex-1 whitespace-nowrap sm:flex-initial">
                            <x-lucide-filter class="size-4 shrink-0" aria-hidden="true" />
                            <span>Terapkan</span>
                        </x-ui.button>
                    </div>
                </div>
            </form>
        </search>

        {{-- Evaluasi Durasi Operasional Laundry per Jenis Layanan (FR-31) --}}
        <section aria-labelledby="duration-eval-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <div>
                    <h2 id="duration-eval-heading" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                        Evaluasi Durasi Operasional per Layanan (FR-31)
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                        Rerata durasi penyelesaian aktual dibandingkan estimasi durasi (Reguler vs Kilat).
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 font-semibold text-slate-700">
                        Rerata Durasi: <strong class="font-mono text-brand-700">{{ $summary['overall_avg_duration_hours'] }} Jam</strong>
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 font-semibold text-emerald-700">
                        Ketepatan Waktu: <strong class="font-mono">{{ $summary['overall_on_time_percentage'] }}%</strong>
                    </span>
                </div>
            </div>

            @if (! empty($summary['service_durations']))
                {{-- Tabel Evaluasi Desktop (>=md) --}}
                <div
                    tabindex="0"
                    role="region"
                    aria-labelledby="duration-eval-heading"
                    class="hidden overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 md:block"
                >
                    <table class="w-full text-left text-sm">
                        <caption class="sr-only">Evaluasi durasi penyelesaian per layanan</caption>
                        <thead class="border-b border-slate-200/80 bg-slate-50/75 text-xs font-bold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th scope="col" class="py-3 pl-5 pr-3">Layanan</th>
                                <th scope="col" class="px-3 py-3">Tipe Paket</th>
                                <th scope="col" class="px-3 py-3 text-center">Target Estimasi</th>
                                <th scope="col" class="px-3 py-3 text-center">Pesanan Selesai</th>
                                <th scope="col" class="px-3 py-3 text-center">Rerata Selesai</th>
                                <th scope="col" class="py-3 pl-3 pr-5 text-right">Ketepatan Waktu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach ($summary['service_durations'] as $duration)
                                <tr class="transition hover:bg-brand-50/30">
                                    <td class="py-3 pl-5 pr-3 font-semibold text-slate-900">{{ $duration['service_name'] }}</td>
                                    <td class="px-3 py-3 whitespace-nowrap">
                                        @if ($duration['is_express'])
                                            <x-ui.badge tone="warning" size="xs">Kilat / Express</x-ui.badge>
                                        @else
                                            <x-ui.badge tone="neutral" size="xs">Reguler</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-center font-mono font-semibold text-slate-800">{{ $duration['target_hours'] }} Jam</td>
                                    <td class="px-3 py-3 text-center text-xs text-slate-600">{{ $duration['completed_count'] }} pesanan</td>
                                    <td class="px-3 py-3 text-center font-mono font-bold {{ $duration['avg_duration_hours'] <= $duration['target_hours'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ $duration['avg_duration_hours'] }} Jam
                                    </td>
                                    <td class="py-3 pl-3 pr-5 text-right font-mono font-bold {{ $duration['on_time_percentage'] >= 80 ? 'text-emerald-700' : 'text-amber-800' }}">
                                        {{ $duration['on_time_percentage'] }}%
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Kartu Evaluasi Mobile (<md) --}}
                <div class="divide-y divide-slate-100 md:hidden">
                    @foreach ($summary['service_durations'] as $duration)
                        <div class="space-y-2.5 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <p class="font-bold text-slate-900 text-sm">{{ $duration['service_name'] }}</p>
                                @if ($duration['is_express'])
                                    <x-ui.badge tone="warning" size="xs" class="shrink-0">Kilat / Express</x-ui.badge>
                                @else
                                    <x-ui.badge tone="neutral" size="xs" class="shrink-0">Reguler</x-ui.badge>
                                @endif
                            </div>
                            <div class="grid grid-cols-2 gap-2 rounded-xl border border-slate-200/80 bg-slate-50/70 p-2.5 text-xs">
                                <div>
                                    <span class="block text-slate-500">Target vs Aktual</span>
                                    <span class="font-mono font-bold text-slate-800">{{ $duration['target_hours'] }}j</span>
                                    <span class="text-slate-500"> / </span>
                                    <span class="font-mono font-bold {{ $duration['avg_duration_hours'] <= $duration['target_hours'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ $duration['avg_duration_hours'] }}j
                                    </span>
                                </div>
                                <div class="text-right">
                                    <span class="block text-slate-500">{{ $duration['completed_count'] }} selesai</span>
                                    <span class="font-mono font-bold {{ $duration['on_time_percentage'] >= 80 ? 'text-emerald-700' : 'text-amber-800' }}">
                                        {{ $duration['on_time_percentage'] }}% tepat waktu
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="px-4 py-8 text-center text-sm text-slate-500">
                    Belum ada data cucian selesai pada rentang tanggal ini.
                </p>
            @endif
        </section>

        {{-- Pratinjau Data Transaksi Operasional --}}
        <section aria-labelledby="reports-tx-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 id="reports-tx-heading" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                        Pratinjau Data Transaksi Operasional
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                        Menampilkan {{ $transactions->firstItem() ?? 0 }} &ndash; {{ $transactions->lastItem() ?? 0 }} dari total {{ $transactions->total() }} pesanan.
                    </p>
                </div>

                {{-- Rekap Metode Pembayaran --}}
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs">
                    <span class="inline-flex items-center gap-1.5 text-slate-600">
                        <span class="size-2 shrink-0 rounded-full bg-brand-700" aria-hidden="true"></span>
                        <span>Tunai: <strong class="font-mono text-slate-900">Rp {{ number_format($summary['payment_methods']['Tunai'], 0, ',', '.') }}</strong></span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-slate-600">
                        <span class="size-2 shrink-0 rounded-full bg-brand-400" aria-hidden="true"></span>
                        <span>QRIS: <strong class="font-mono text-slate-900">Rp {{ number_format($summary['payment_methods']['QRIS'], 0, ',', '.') }}</strong></span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-slate-600">
                        <span class="size-2 shrink-0 rounded-full bg-slate-500" aria-hidden="true"></span>
                        <span>Transfer: <strong class="font-mono text-slate-900">Rp {{ number_format($summary['payment_methods']['Transfer'], 0, ',', '.') }}</strong></span>
                    </span>
                </div>
            </div>

            @if ($transactions->isEmpty())
                <div class="p-8 text-center sm:p-12">
                    <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                        <x-lucide-file-search class="size-6" aria-hidden="true" />
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-slate-900 sm:text-base">Tidak ada transaksi ditemukan</h3>
                    <p class="mt-1 text-xs text-slate-500 sm:text-sm">Coba ubah rentang tanggal atau bersihkan filter pencarian.</p>
                </div>
            @else
                {{-- Tabel Desktop (>=xl) --}}
                <div
                    tabindex="0"
                    role="region"
                    aria-labelledby="reports-tx-heading"
                    class="hidden overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 xl:block"
                >
                    <table class="w-full text-left text-sm text-slate-600">
                        <caption class="sr-only">Pratinjau data transaksi operasional</caption>
                        <thead class="border-b border-slate-200/80 bg-slate-50/75 text-xs font-bold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th scope="col" class="py-3.5 pl-4 pr-2.5">No. Nota</th>
                                <th scope="col" class="px-2.5 py-3.5">Tanggal</th>
                                <th scope="col" class="px-2.5 py-3.5">Pelanggan</th>
                                <th scope="col" class="px-2.5 py-3.5">Layanan</th>
                                <th scope="col" class="px-2.5 py-3.5 text-center">Status</th>
                                <th scope="col" class="px-2.5 py-3.5 text-center">Bayar</th>
                                <th scope="col" class="px-2.5 py-3.5 text-right">Total</th>
                                <th scope="col" class="py-3.5 pl-2.5 pr-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($transactions as $tx)
                                <tr class="transition hover:bg-brand-50/30">
                                    {{-- Kode Transaksi --}}
                                    <td class="whitespace-nowrap py-3.5 pl-4 pr-2.5">
                                        <a
                                            href="{{ route('admin.transactions.show', $tx) }}"
                                            class="font-mono font-bold text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                        >
                                            {{ $tx->transaction_code }}
                                        </a>
                                        <div class="mt-0.5 text-xs text-slate-500">
                                            Kasir: {{ $tx->creator?->name ?? 'Staf' }}
                                        </div>
                                    </td>

                                    {{-- Tanggal Masuk --}}
                                    <td class="whitespace-nowrap px-2.5 py-3.5">
                                        <div class="text-xs font-medium text-slate-800">
                                            {{ $tx->created_at->format('d M Y') }}
                                        </div>
                                        <div class="text-xs text-slate-500">
                                            {{ $tx->created_at->format('H:i') }} WIB
                                        </div>
                                    </td>

                                    {{-- Pelanggan --}}
                                    <td class="max-w-[140px] px-2.5 py-3.5">
                                        <div class="truncate font-semibold text-slate-900">
                                            {{ $tx->customer?->name ?? 'Pelanggan Umum' }}
                                        </div>
                                        <div class="text-xs tabular-nums text-slate-500">
                                            {{ $tx->customer?->phone ?? '-' }}
                                        </div>
                                    </td>

                                    {{-- Layanan & Qty --}}
                                    <td class="max-w-[165px] px-2.5 py-3.5">
                                        <div
                                            class="truncate text-xs text-slate-800"
                                            title="{{ $tx->details->map(fn ($d) => ($d->service?->name ?? 'Layanan') . ' (' . number_format((float) $d->weight, 2, ',', '.') . ' ' . ($d->service?->unit === 'meter' ? 'm²' : ($d->service?->unit ?? 'kg')) . ')')->implode(', ') }}"
                                        >
                                            @if ($tx->details->isNotEmpty())
                                                @php $firstDetail = $tx->details->first(); @endphp
                                                {{ $firstDetail->service?->name ?? 'Layanan' }}
                                                <span class="font-semibold text-brand-700">({{ number_format((float) $firstDetail->weight, 2, ',', '.') }} {{ $firstDetail->service?->unit === 'meter' ? 'm²' : ($firstDetail->service?->unit ?? 'kg') }})</span>
                                                @if ($tx->details->count() > 1)
                                                    <span class="text-xs text-slate-500">+{{ $tx->details->count() - 1 }} lainnya</span>
                                                @endif
                                            @else
                                                <span class="text-slate-500">-</span>
                                            @endif
                                        </div>
                                    </td>

                                    {{-- Status Cucian --}}
                                    <td class="whitespace-nowrap px-2.5 py-3.5 text-center">
                                        <x-ui.status-badge :status="$tx->status" size="sm" />
                                    </td>

                                    {{-- Status Pembayaran --}}
                                    <td class="whitespace-nowrap px-2.5 py-3.5 text-center">
                                        <x-ui.payment-badge :status="$tx->payment_status" size="sm" />
                                    </td>

                                    {{-- Total Tagihan --}}
                                    <td class="whitespace-nowrap px-2.5 py-3.5 text-right font-mono">
                                        <div class="font-bold tabular-nums text-slate-900">
                                            Rp {{ number_format($tx->total_amount, 0, ',', '.') }}
                                        </div>
                                        @if ($tx->remaining_amount > 0)
                                            <div class="text-xs font-medium text-rose-700">
                                                Sisa: Rp {{ number_format($tx->remaining_amount, 0, ',', '.') }}
                                            </div>
                                        @endif
                                    </td>

                                    {{-- Aksi --}}
                                    <td class="whitespace-nowrap py-3.5 pl-2.5 pr-4 text-right">
                                        <x-ui.button :href="route('admin.transactions.show', $tx)" variant="soft" size="xs">
                                            <span>Detail</span>
                                            <x-lucide-chevron-right class="size-3.5" aria-hidden="true" />
                                        </x-ui.button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Kartu Mobile & Tablet (<xl) --}}
                <div class="divide-y divide-slate-100 xl:hidden">
                    @foreach ($transactions as $tx)
                        <div class="space-y-3 p-4 sm:p-5">
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="min-w-0">
                                    <a
                                        href="{{ route('admin.transactions.show', $tx) }}"
                                        class="inline-block rounded font-mono text-sm font-bold text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    >
                                        {{ $tx->transaction_code }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $tx->created_at->format('d M Y, H:i') }} WIB &middot; Kasir: {{ $tx->creator?->name ?? 'Staf' }}
                                    </p>
                                </div>

                                <div class="flex shrink-0 flex-wrap items-center justify-end gap-1.5">
                                    <x-ui.status-badge :status="$tx->status" size="sm" />
                                </div>
                            </div>

                            <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 px-3 py-2 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="truncate font-semibold text-slate-900">{{ $tx->customer?->name ?? 'Pelanggan Umum' }}</span>
                                    <span class="shrink-0 font-mono text-slate-600">{{ $tx->customer?->phone ?? '-' }}</span>
                                </div>
                                <p class="mt-1 truncate text-slate-600">
                                    @if ($tx->details->isNotEmpty())
                                        @php $firstDetail = $tx->details->first(); @endphp
                                        {{ $firstDetail->service?->name ?? 'Layanan' }}
                                        <span class="font-semibold text-brand-700">({{ number_format((float) $firstDetail->weight, 2, ',', '.') }} {{ $firstDetail->service?->unit === 'meter' ? 'm²' : ($firstDetail->service?->unit ?? 'kg') }})</span>
                                        @if ($tx->details->count() > 1)
                                            <span class="text-slate-500">+{{ $tx->details->count() - 1 }} lainnya</span>
                                        @endif
                                    @else
                                        Tanpa rincian layanan
                                    @endif
                                </p>
                            </div>

                            <div class="flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5">
                                <div>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="font-mono text-sm font-bold tabular-nums text-slate-900">
                                            Rp {{ number_format($tx->total_amount, 0, ',', '.') }}
                                        </span>
                                        <x-ui.payment-badge :status="$tx->payment_status" size="sm" />
                                    </div>
                                    @if ($tx->remaining_amount > 0)
                                        <p class="mt-0.5 text-xs font-medium text-rose-700">
                                            Sisa: Rp {{ number_format($tx->remaining_amount, 0, ',', '.') }}
                                        </p>
                                    @endif
                                </div>

                                <x-ui.button :href="route('admin.transactions.show', $tx)" variant="soft" size="sm" class="shrink-0">
                                    <span>Detail</span>
                                    <x-lucide-chevron-right class="size-3.5" aria-hidden="true" />
                                </x-ui.button>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($transactions->hasPages())
                    <div class="border-t border-slate-100 bg-slate-50/50 px-4 py-3.5 sm:px-5">
                        {{ $transactions->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
</x-layouts::app>
