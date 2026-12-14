@php
    $currentRoutePrefix = $routePrefix ?? (request()->routeIs('admin.*') ? 'admin' : 'staff');
    $pendingCount = $counts['Menunggu Verifikasi'] ?? 0;
    $sortParams = ['sort' => $sort, 'dir' => $direction];
    $tabs = [
        'Menunggu Verifikasi' => ['label' => 'Menunggu', 'count' => $pendingCount],
        'Terverifikasi' => ['label' => 'Terverifikasi', 'count' => $counts['Terverifikasi'] ?? 0],
        'Ditolak' => ['label' => 'Ditolak', 'count' => $counts['Ditolak'] ?? 0],
        'Tidak Diperlukan' => ['label' => 'Tanpa Verifikasi', 'count' => $counts['Tidak Diperlukan'] ?? 0],
        'Semua' => ['label' => 'Semua', 'count' => array_sum($counts)],
    ];

@endphp

<x-layouts::app title="Verifikasi Pembayaran">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Verifikasi Pembayaran</h1>
            <p class="mt-2 text-sm text-slate-600">Cocokkan bukti transfer dan QRIS sebelum menyetujui pembayaran.</p>
        </div>

        @if (session('success'))
            <x-ui.alert variant="success" dismissible>
                {{ session('success') }}
            </x-ui.alert>
        @endif

        @if (session('error'))
            <x-ui.alert variant="destructive" dismissible>
                {{ session('error') }}
            </x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert variant="destructive" title="Verifikasi pembayaran tidak dapat diproses:" dismissible>
                <ul class="list-inside list-disc space-y-0.5 pl-1 text-sm font-normal">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <search aria-label="Filter pembayaran" class="flex flex-wrap items-center justify-between gap-2.5 rounded-2xl border border-slate-200 bg-white p-3">
            <x-ui.tabs variant="segmented" aria-label="Filter status verifikasi pembayaran" class="flex-nowrap! overflow-x-auto">
                @foreach ($tabs as $value => $tab)
                    <x-ui.tab
                        :href="route($currentRoutePrefix . '.payments.index', array_filter(['status' => $value, 'search' => $search] + $sortParams))"
                        :active="$statusFilter === $value"
                        :badge="$tab['count']"
                        class="min-h-8! pointer-coarse:min-h-11! whitespace-nowrap px-2! py-1! text-xs focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
                    >
                        {{ $tab['label'] }}
                    </x-ui.tab>
                @endforeach
            </x-ui.tabs>

            <form method="GET" action="{{ route("{$currentRoutePrefix}.payments.index") }}" class="flex w-full min-w-0 items-center gap-2 sm:w-auto sm:flex-1 sm:max-w-sm">
                @if ($sort && $direction)
                    <input type="hidden" name="sort" value="{{ $sort }}">
                    <input type="hidden" name="dir" value="{{ $direction }}">
                @endif
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <div class="relative min-w-0 flex-1">
                    <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                    <input
                        type="search"
                        name="search"
                        aria-label="Cari kode nota atau nama pelanggan"
                        value="{{ $search }}"
                        spellcheck="false"
                        autocomplete="off"
                        enterkeyhint="search"
                        placeholder="Cari kode nota atau nama..."
                        class="h-10 pointer-coarse:h-11 w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50/70 pl-9 {{ $search !== '' ? 'pr-11' : 'pr-3' }} text-sm text-slate-800 transition-colors placeholder:text-slate-500 hover:border-slate-300 hover:bg-white focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                    >
                    @if ($search !== '')
                        <a
                            href="{{ route("{$currentRoutePrefix}.payments.index", ['status' => $statusFilter] + $sortParams) }}"
                            class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
                            title="Hapus pencarian"
                            aria-label="Hapus pencarian"
                        >
                            <x-lucide-x class="size-4" aria-hidden="true" />
                        </a>
                    @endif
                </div>
                <x-ui.button type="submit" size="md" class="h-10! pointer-coarse:h-11! shrink-0 px-3.5!">
                    <x-lucide-search class="size-4 shrink-0" aria-hidden="true" />
                    <span>Cari</span>
                </x-ui.button>
                @if ($search !== '' || $statusFilter !== 'pending')
                    <x-ui.button :href="route($currentRoutePrefix . '.payments.index')" variant="secondary" size="md" class="h-10! pointer-coarse:h-11! shrink-0 px-3!" title="Reset semua filter">
                        <x-lucide-rotate-ccw class="size-4 shrink-0" aria-hidden="true" />
                        <span class="sr-only sm:not-sr-only">Reset</span>
                    </x-ui.button>
                @endif
            </form>
        </search>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 px-4 py-3 sm:px-5">
                <h2 id="payments-queue-heading" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Antrean Bukti Pembayaran</h2>
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Bukti yang paling lama menunggu ditampilkan paling atas.</p>
            </div>

            @if ($payments->isNotEmpty())
                {{-- Tabel Desktop (>=xl) --}}
                <div
                    tabindex="0"
                    role="region"
                    aria-labelledby="payments-queue-heading"
                    class="hidden overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 xl:block"
                >
                    <table class="w-full text-left text-sm">
                        <caption class="sr-only">Antrean verifikasi bukti pembayaran</caption>
                        <thead class="border-b border-slate-200/80 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-600">
                            <tr>
                                <x-ui.sort-header column="paid_at" label="Diunggah" :sort="$sort" :direction="$direction" class="px-4 py-3" />
                                <th scope="col" class="px-4 py-3">Nota &amp; Pelanggan</th>
                                <x-ui.sort-header column="method" label="Metode" :sort="$sort" :direction="$direction" class="px-4 py-3" />
                                <x-ui.sort-header column="amount" label="Nominal" :sort="$sort" :direction="$direction" align="right" class="px-4 py-3 text-right" />
                                <x-ui.sort-header column="status" label="Status" :sort="$sort" :direction="$direction" class="px-4 py-3" />
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($payments as $payment)
                                <tr data-detail-row class="cursor-pointer transition-colors hover:bg-brand-50/30">
                                    <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs tabular-nums text-slate-600">
                                        {{ $payment->paid_at?->format('d M Y, H:i') ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <a
                                            data-detail-link
                                            href="{{ route($currentRoutePrefix . '.payments.show', $payment) }}"
                                            class="rounded text-left font-mono text-sm font-bold text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                        >
                                            {{ $payment->transaction?->transaction_code ?? '-' }}
                                        </a>
                                        <p class="max-w-[240px] truncate text-xs text-slate-600 sm:text-sm">{{ $payment->transaction?->customer?->name ?? '-' }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-slate-700">{{ $payment->method }}</td>
                                    <td class="whitespace-nowrap px-4 py-3.5 text-right font-mono font-bold tabular-nums text-slate-900">
                                        <x-ui.money :value="$payment->amount" />
                                        <span class="block font-sans text-xs font-normal text-slate-500">{{ $payment->payment_type }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <x-ui.verification-badge :status="$payment->verification_status" size="sm" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Kartu Mobile & Tablet (<xl) --}}
                <div class="divide-y divide-slate-100 xl:hidden">
                    @foreach ($payments as $payment)
                        <div
                            data-detail-row class="cursor-pointer space-y-3 p-4 transition-colors hover:bg-brand-50/30 sm:p-5"
                        >
                            {{-- Baris 1: Kode Nota & Status Verifikasi --}}
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="min-w-0 flex-1">
                                    <a
                                        data-detail-link
                                        href="{{ route($currentRoutePrefix . '.payments.show', $payment) }}"
                                        class="rounded text-left font-mono text-sm font-bold tracking-tight text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                    >
                                        {{ $payment->transaction?->transaction_code ?? '-' }}
                                    </a>
                                    <p class="mt-0.5 truncate text-sm font-semibold text-slate-800">
                                        {{ $payment->transaction?->customer?->name ?? 'Pelanggan Umum' }}
                                    </p>
                                </div>
                                <x-ui.verification-badge :status="$payment->verification_status" size="sm" class="shrink-0" />
                            </div>

                            {{-- Baris 2: Waktu Unggah & Metode --}}
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-slate-50/80 px-3 py-2 text-xs">
                                <span class="font-mono tabular-nums text-slate-600">
                                    {{ $payment->paid_at?->format('d M Y, H:i') ?? '-' }}
                                </span>
                                <span class="font-semibold text-slate-700">
                                    {{ $payment->method }} &middot; {{ $payment->payment_type }}
                                </span>
                            </div>

                            {{-- Baris 3: Nominal --}}
                            <div class="flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                                <span class="text-xs text-slate-500">Nominal Bukti</span>
                                <span class="font-mono text-sm font-bold tabular-nums text-slate-900">
                                    <x-ui.money :value="$payment->amount" />
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($payments->hasPages())
                    <div class="border-t border-slate-100 bg-slate-50/50 px-4 py-3.5 sm:px-5">
                        {{ $payments->links() }}
                    </div>
                @endif
            @else
                <div class="p-8 text-center sm:p-12">
                    <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">
                        <x-lucide-shield-check class="size-6" aria-hidden="true" />
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-slate-900">
                        {{ $statusFilter === 'Menunggu Verifikasi' ? 'Tidak ada bukti yang menunggu verifikasi' : 'Data pembayaran tidak ditemukan' }}
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Bukti transfer atau QRIS baru dari pelanggan akan muncul di sini.
                    </p>
                    @if ($search !== '')
                        <div class="mt-4">
                            <x-ui.button :href="route($currentRoutePrefix . '.payments.index', ['status' => $statusFilter] + $sortParams)" variant="secondary" size="sm">
                                Hapus Pencarian
                            </x-ui.button>
                        </div>
                    @endif
                </div>
            @endif
        </div>


    </div>
</x-layouts::app>
