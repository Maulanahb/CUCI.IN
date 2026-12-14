<x-layouts::app title="Laporan Operasional & Keuangan">
    @php
        $today = now()->toImmutable();
        $first = $today->startOfMonth();
        $presets = [
            'Hari Ini' => [$today, $today],
            '7 Hari Terakhir' => [$today->subDays(6), $today],
            'Bulan Ini' => [$first, $today],
            'Bulan Lalu' => [$first->subMonth(), $first->subDay()],
            '3 Bulan Terakhir' => [$first->subMonths(2), $today],
            '6 Bulan Terakhir' => [$first->subMonths(5), $today],
            'Tahun Ini' => [$today->startOfYear(), $today],
        ];
        $ranges = array_map(fn ($range) => [$range[0]->toDateString(), $range[1]->toDateString()], $presets);

        $exportButton = 'inline-flex min-h-10 pointer-coarse:min-h-11 flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-xl border border-brand-200 bg-brand-50 px-2.5 py-2 text-xs font-semibold text-brand-700 transition-colors hover:border-brand-300 hover:bg-brand-100 hover:text-brand-800 sm:flex-none sm:px-3 sm:text-sm';
        $toolbarControl = 'h-10 pointer-coarse:h-11 w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50/70 px-3 text-sm text-slate-800 transition-colors hover:border-slate-300 hover:bg-white focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20';
        $popoverControl = 'h-10 pointer-coarse:h-11 w-full min-w-0 rounded-xl border border-slate-300 bg-white px-2.5 text-sm text-slate-900 transition-colors focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 aria-invalid:border-rose-300';
        $monthNames = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthNames[sprintf('%02d', $m)] = $first->month($m)->locale('id')->monthName;
        }
        $hasActiveFilters = ($filters['status'] ?? 'all') !== 'all'
            || ($filters['payment_status'] ?? 'all') !== 'all'
            || filled($filters['search'] ?? '')
            || request()->hasAny(['start_date', 'end_date', 'month']);
    @endphp
    <div class="@container space-y-5"
        x-data="{
            periodOpen: false,
            startDate: @js(is_string($dateInputs['start_date']) ? $dateInputs['start_date'] : ''),
            endDate: @js(is_string($dateInputs['end_date']) ? $dateInputs['end_date'] : ''),
            status: @js($filters['status'] ?? 'all'),
            paymentStatus: @js($filters['payment_status'] ?? 'all'),
            search: @js($filters['search'] ?? ''),
            selectedMonth: @js(substr($selectedMonth ?? '', 5)),
            selectedYear: @js(substr($selectedMonth ?? $today->toDateString(), 0, 4)),
            ranges: @js($ranges),
            monthNames: @js($monthNames),
            get filterQuery() {
                return new URLSearchParams({
                    start_date: this.startDate, end_date: this.endDate, status: this.status,
                    payment_status: this.paymentStatus, search: this.search
                }).toString();
            },
            get activePreset() {
                return Object.keys(this.ranges).find(key =>
                    this.ranges[key][0] === this.startDate && this.ranges[key][1] === this.endDate
                );
            },
            formatShortDate(value) {
                if (!value) return '...';
                const date = new Date(value + 'T00:00:00');
                return isNaN(date) ? value : date.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
            },
            get periodPrimaryLabel() {
                if (this.activePreset) return this.activePreset;
                if (this.selectedMonth && this.monthNames[this.selectedMonth]) {
                    return this.monthNames[this.selectedMonth] + ' ' + this.selectedYear;
                }
                return 'Rentang Kustom';
            },
            get periodRangeText() {
                return this.formatShortDate(this.startDate) + ' - ' + this.formatShortDate(this.endDate);
            },
            exportUrl(base) {
                if (!this.startDate && !this.endDate && @js($dateErrors->has('month'))) return base + '?' + new URLSearchParams(window.location.search);
                return base + '?' + this.filterQuery;
            },
            applyRange([start, end]) {
                this.startDate = start;
                this.endDate = end;
                this.periodOpen = false;
                this.$nextTick(() => this.$refs.filterForm.requestSubmit());
            },
            applyMonth() {
                if (!this.selectedMonth) return;
                const prefix = this.selectedYear + '-' + this.selectedMonth + '-';
                const lastDay = new Date(this.selectedYear, Number(this.selectedMonth), 0).getDate();
                this.applyRange([prefix + '01', prefix + lastDay]);
            }
        }"
    >
        {{-- Header & Aksi Ekspor --}}
        <div class="flex flex-col gap-4 @min-[60rem]:flex-row @min-[60rem]:items-end @min-[60rem]:justify-between">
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
                    Rekap transaksi, omzet kasir, piutang, dan unduh dokumen siap cetak.
                </p>
            </div>

            <div role="group" aria-label="Ekspor laporan" class="flex shrink-0 items-center gap-2">
                <a
                    href="{{ route('admin.reports.export.pdf', request()->query()) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    id="btn-export-pdf"
                    :href="exportUrl('{{ route('admin.reports.export.pdf') }}')"
                    class="{{ $exportButton }}"
                    data-tooltip="Cetak atau unduh ringkasan PDF"
                >
                    <x-lucide-file-text class="size-4 shrink-0 text-rose-700" aria-hidden="true" />
                    <span class="sr-only @md:not-sr-only">Cetak PDF</span>
                    <span aria-hidden="true" class="@md:hidden">PDF</span>
                </a>

                <a
                    href="{{ route('admin.reports.export.excel', request()->query()) }}"
                    id="btn-export-excel"
                    :href="exportUrl('{{ route('admin.reports.export.excel') }}')"
                    class="{{ $exportButton }}"
                    data-tooltip="Unduh laporan Excel (.xls)"
                >
                    <x-lucide-file-spreadsheet class="size-4 shrink-0 text-emerald-700" aria-hidden="true" />
                    <span class="sr-only @md:not-sr-only">Ekspor Excel (.xls)</span>
                    <span aria-hidden="true" class="@md:hidden">Excel</span>
                </a>

                <a
                    href="{{ route('admin.reports.export.csv', request()->query()) }}"
                    id="btn-export-csv"
                    :href="exportUrl('{{ route('admin.reports.export.csv') }}')"
                    class="{{ $exportButton }}"
                    data-tooltip="Unduh seluruh transaksi hasil filter dalam format CSV"
                >
                    <x-lucide-download class="size-4 shrink-0 text-brand-700" aria-hidden="true" />
                    <span class="sr-only @md:not-sr-only">CSV Streaming</span>
                    <span aria-hidden="true" class="@md:hidden">CSV</span>
                </a>
            </div>
        </div>

        {{-- Toolbar Filter Tunggal (Ringkas + Popover Periode) --}}
        <search aria-label="Filter laporan" class="block rounded-2xl border border-slate-200 bg-white p-3 sm:p-3.5">
            <form novalidate x-ref="filterForm" method="GET" action="{{ route('admin.reports.index') }}" class="space-y-3">
                @if ($sort && $direction)
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <input type="hidden" name="dir" value="{{ $direction }}">
                @endif
                <div class="flex flex-col gap-2.5 @min-[56rem]:flex-row @min-[56rem]:items-center">
                    {{-- 1. Pemilih Periode Tunggal (Trigger + Popover) --}}
                    <div class="relative shrink-0" @click.outside="periodOpen = false" @keydown.escape.window="periodOpen = false">
                        <button
                            type="button"
                            id="btn-period-picker"
                            @click="periodOpen = !periodOpen"
                            :aria-expanded="periodOpen.toString()"
                            aria-controls="report-period-panel"
                            class="inline-flex h-10 pointer-coarse:h-11 w-full cursor-pointer items-center justify-between gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3 text-left text-sm transition-colors hover:border-slate-300 hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 @min-[56rem]:w-auto"
                            :class="periodOpen ? 'border-brand-600 bg-white ring-2 ring-brand-500/20' : ''"
                        >
                            <span class="flex min-w-0 items-center gap-2">
                                <x-lucide-calendar-days class="size-4 shrink-0 text-brand-700" aria-hidden="true" />
                                <span class="truncate font-semibold text-slate-900" x-text="periodPrimaryLabel">
                                    {{ $selectedMonth ? ($monthNames[substr($selectedMonth, 5)] ?? '').' '.substr($selectedMonth, 0, 4) : 'Periode' }}
                                </span>
                                <span class="hidden text-slate-300 sm:inline" aria-hidden="true">|</span>
                                <span class="hidden whitespace-nowrap font-mono text-xs tabular-nums text-slate-600 sm:inline" x-text="periodRangeText">
                                    {{ $filters['start_date']?->translatedFormat('d M Y') }} - {{ $filters['end_date']?->translatedFormat('d M Y') }}
                                </span>
                            </span>
                            <span class="inline-flex shrink-0 text-slate-500 transition-transform duration-150" :class="periodOpen ? 'rotate-180 text-brand-700' : ''">
                                <x-lucide-chevron-down class="size-4" aria-hidden="true" />
                            </span>
                        </button>

                        {{-- Popover Periode: Preset Cepat + Pilih Bulan + Rentang Kustom --}}
                        <div
                            id="report-period-panel"
                            x-cloak
                            x-show="periodOpen"
                            class="absolute left-0 top-full z-30 mt-2 w-full min-w-[min(100vw-2rem,20rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm ring-1 ring-slate-900/5 sm:w-[34rem]"
                        >
                            <div class="grid grid-cols-1 divide-y divide-slate-100 sm:grid-cols-[12.5rem_1fr] sm:divide-x sm:divide-y-0">
                                {{-- Kolom Kiri: Preset Cepat --}}
                                <div class="p-3">
                                    <p class="mb-2 px-2 text-xs font-semibold text-slate-500">Preset Cepat</p>
                                    <div class="grid grid-cols-2 gap-1 sm:grid-cols-1">
                                        @foreach ($ranges as $label => $range)
                                            <button
                                                type="button"
                                                @click="applyRange(ranges['{{ $label }}'])"
                                                :aria-pressed="(activePreset === '{{ $label }}').toString()"
                                                class="flex min-h-9 pointer-coarse:min-h-11 w-full cursor-pointer items-center justify-between rounded-lg px-2.5 text-left text-xs font-medium text-slate-700 transition-colors hover:bg-slate-100 aria-pressed:bg-brand-50 aria-pressed:font-semibold aria-pressed:text-brand-700"
                                            >
                                                <span>{{ $label }}</span>
                                                <x-lucide-check
                                                    class="size-3.5 shrink-0 text-brand-700"
                                                    x-show="activePreset === '{{ $label }}'"
                                                    aria-hidden="true"
                                                />
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- Kolom Kanan: Pilih Bulan & Rentang Kustom --}}
                                <div class="flex flex-col divide-y divide-slate-100">
                                    <div class="p-3.5">
                                        <p class="mb-2 text-xs font-semibold text-slate-500">Pilih per Bulan</p>
                                        <div class="grid grid-cols-[1fr_6rem] gap-2">
                                            <select id="filter_month" aria-label="Bulan" x-model="selectedMonth" @change="$nextTick(() => applyMonth())" class="{{ $popoverControl }}">
                                                <option value="">Pilih bulan</option>
                                                @foreach ($monthNames as $monthValue => $monthLabel)
                                                    <option value="{{ $monthValue }}">{{ $monthLabel }}</option>
                                                @endforeach
                                            </select>
                                            <select id="filter_year" aria-label="Tahun" x-model="selectedYear" @change="$nextTick(() => applyMonth())" class="{{ $popoverControl }}">
                                                @foreach ($availableYears as $year)
                                                    <option value="{{ $year }}">{{ $year }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="flex flex-1 flex-col justify-between gap-3 p-3.5">
                                        <div>
                                            <p class="mb-2 text-xs font-semibold text-slate-500">Atau Rentang Tanggal Kustom</p>
                                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                                <div>
                                                    <x-ui.label for="input_start_date" class="mb-1">Dari Tanggal</x-ui.label>
                                                    <input
                                                        type="date"
                                                        id="input_start_date"
                                                        name="start_date"
                                                        x-model="startDate"
                                                        value="{{ is_string($dateInputs['start_date']) ? $dateInputs['start_date'] : '' }}"
                                                        @if ($dateErrors->has('start_date')) aria-invalid="true" aria-describedby="report-date-error" @endif
                                                        @change="selectedMonth = ''"
                                                        class="{{ $popoverControl }}"
                                                    >
                                                </div>
                                                <div>
                                                    <x-ui.label for="input_end_date" class="mb-1">Sampai Tanggal</x-ui.label>
                                                    <input
                                                        type="date"
                                                        id="input_end_date"
                                                        name="end_date"
                                                        x-model="endDate"
                                                        value="{{ is_string($dateInputs['end_date']) ? $dateInputs['end_date'] : '' }}"
                                                        @if ($dateErrors->has('end_date')) aria-invalid="true" aria-describedby="report-date-error" @endif
                                                        @change="selectedMonth = ''"
                                                        class="{{ $popoverControl }}"
                                                    >
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-end gap-2 pt-1">
                                            <button
                                                type="button"
                                                @click="periodOpen = false"
                                                class="inline-flex min-h-9 cursor-pointer items-center rounded-lg px-3 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900"
                                            >
                                                Tutup
                                            </button>
                                            <x-ui.button type="submit" size="sm">
                                                Terapkan Rentang
                                            </x-ui.button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Status Cucian (Auto-submit) --}}
                    <div class="min-w-0 @min-[56rem]:w-44">
                        <label for="filter_status" class="sr-only">Status Cucian</label>
                        <select
                            id="filter_status"
                            name="status"
                            x-model="status"
                            @change="$refs.filterForm.requestSubmit()"
                            class="{{ $toolbarControl }}"
                        >
                            <option value="all">Semua Status Cucian</option>
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                                    {{ $status->value === 'Diproses' ? 'Sedang Diproses' : $status->value }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 3. Status Bayar (Auto-submit) --}}
                    <div class="min-w-0 @min-[56rem]:w-44">
                        <label for="filter_payment" class="sr-only">Status Bayar</label>
                        <select
                            id="filter_payment"
                            name="payment_status"
                            x-model="paymentStatus"
                            @change="$refs.filterForm.requestSubmit()"
                            class="{{ $toolbarControl }}"
                        >
                            <option value="all">Semua Status Bayar</option>
                            <option value="Lunas" @selected($filters['payment_status'] === 'Lunas')>Lunas</option>
                            <option value="DP" @selected($filters['payment_status'] === 'DP')>DP (Sebagian)</option>
                            <option value="Belum Bayar" @selected($filters['payment_status'] === 'Belum Bayar')>Belum Bayar</option>
                            <option value="Perlu Refund" @selected($filters['payment_status'] === 'Perlu Refund')>Perlu Refund</option>
                            <option value="Dibatalkan" @selected($filters['payment_status'] === 'Dibatalkan')>Dibatalkan</option>
                        </select>
                    </div>

                    {{-- 4. Pencarian Nota / Nama --}}
                    <div class="relative min-w-0 flex-1">
                        <label for="filter_search" class="sr-only">Cari Nota atau Nama Pelanggan</label>
                        <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                        <input
                            type="search"
                            id="filter_search"
                            name="search"
                            x-model="search"
                            value="{{ $filters['search'] }}"
                            spellcheck="false"
                            autocomplete="off"
                            enterkeyhint="search"
                            placeholder="Cari nota atau nama pelanggan..."
                            class="{{ $toolbarControl }} pl-9"
                        >
                    </div>

                    {{-- 5. Aksi Cari & Reset --}}
                    <div class="flex shrink-0 items-center gap-2">
                        <x-ui.button type="submit" id="btn-apply-filter" size="md" class="h-10! pointer-coarse:h-11! flex-1 px-3.5! @min-[56rem]:flex-initial">
                            <x-lucide-search class="size-4 shrink-0" aria-hidden="true" />
                            <span>Terapkan</span>
                        </x-ui.button>
                        @if ($hasActiveFilters || $sort)
                            <x-ui.button
                                :href="route('admin.reports.index')"
                                variant="secondary"
                                size="md"
                                class="h-10! pointer-coarse:h-11! shrink-0 px-3!"
                                data-tooltip="Reset semua filter ke bulan berjalan"
                            >
                                <x-lucide-rotate-ccw class="size-4 shrink-0" aria-hidden="true" />
                                <span class="sr-only sm:not-sr-only">Reset</span>
                            </x-ui.button>
                        @endif
                    </div>
                </div>

                @if ($dateErrors->isNotEmpty())
                    <div id="report-date-error" role="alert" class="rounded-xl border border-rose-300 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-800">
                        {{ $dateErrors->first() }}
                    </div>
                @endif
            </form>
        </search>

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

        {{-- Evaluasi Durasi Operasional Laundry per Jenis Layanan (FR-31) --}}
        <section aria-labelledby="duration-eval-heading" class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <div>
                    <h2 id="duration-eval-heading" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                        Evaluasi Durasi Operasional per Layanan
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
                                <x-ui.sort-header column="code" label="No. Nota" :sort="$sort" :direction="$direction" class="py-3.5 pl-4 pr-2.5" />
                                <x-ui.sort-header column="date" label="Tanggal" :sort="$sort" :direction="$direction" class="px-2.5 py-3.5" />
                                <th scope="col" class="px-2.5 py-3.5">Pelanggan</th>
                                <th scope="col" class="px-2.5 py-3.5">Layanan</th>
                                <x-ui.sort-header column="status" label="Status" :sort="$sort" :direction="$direction" align="center" class="px-2.5 py-3.5 text-center" />
                                <th scope="col" class="px-2.5 py-3.5 text-center">Bayar</th>
                                <x-ui.sort-header column="total" label="Total" :sort="$sort" :direction="$direction" align="right" class="py-3.5 pl-2.5 pr-4 text-right" />
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($transactions as $tx)
                                <tr data-detail-row class="cursor-pointer transition hover:bg-brand-50/30">
                                    {{-- Kode Transaksi --}}
                                    <td class="whitespace-nowrap py-3.5 pl-4 pr-2.5">
                                        <a
                                            data-detail-link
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
                                            data-tooltip="{{ $tx->details->map(fn ($d) => ($d->service?->name ?? 'Layanan') . ' (' . number_format((float) $d->weight, 2, ',', '.') . ' ' . ($d->service?->unit === 'meter' ? 'm²' : ($d->service?->unit ?? 'kg')) . ')')->implode(', ') }}"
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
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Kartu Mobile & Tablet (<xl) --}}
                <div class="divide-y divide-slate-100 xl:hidden">
                    @foreach ($transactions as $tx)
                        <div data-detail-row class="cursor-pointer space-y-3 p-4 transition hover:bg-brand-50/30 sm:p-5">
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="min-w-0">
                                    <a
                                        data-detail-link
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
                                <span class="font-mono text-sm font-bold tabular-nums text-slate-900">
                                    Rp {{ number_format($tx->total_amount, 0, ',', '.') }}
                                </span>
                                <div class="flex items-center gap-2">
                                    @if ($tx->remaining_amount > 0)
                                        <span class="text-xs font-medium text-rose-700">
                                            Sisa: Rp {{ number_format($tx->remaining_amount, 0, ',', '.') }}
                                        </span>
                                    @endif
                                    <x-ui.payment-badge :status="$tx->payment_status" size="sm" />
                                </div>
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
