@php
    $currentRoutePrefix = $routePrefix ?? (request()->routeIs('admin.*') ? 'admin' : 'staff');
    $pendingCount = $counts['Menunggu Verifikasi'] ?? 0;
    $tabs = [
        'Menunggu Verifikasi' => ['label' => 'Menunggu', 'count' => $pendingCount],
        'Terverifikasi' => ['label' => 'Terverifikasi', 'count' => $counts['Terverifikasi'] ?? 0],
        'Ditolak' => ['label' => 'Ditolak', 'count' => $counts['Ditolak'] ?? 0],
        'Semua' => ['label' => 'Semua', 'count' => array_sum($counts)],
    ];

    $paymentsPayloadMap = $payments->mapWithKeys(function ($payment) use ($currentRoutePrefix) {
        $trx = $payment->transaction;
        $rem = (float) ($trx?->remaining_amount ?? 0);
        $amt = (float) $payment->amount;
        $isPending = $payment->isPendingVerification();
        $exceeds = $isPending && $amt > $rem;

        return [
            $payment->id => [
                'id' => $payment->id,
                'transaction_code' => $trx?->transaction_code ?? '-',
                'customer_name' => $trx?->customer?->name ?? 'Pelanggan Umum',
                'customer_phone' => $trx?->customer?->phone ?? '-',
                'method' => $payment->method ?? 'Transfer',
                'payment_type' => $payment->payment_type ?? 'Pelunasan',
                'amount' => $amt,
                'amount_formatted' => 'Rp ' . number_format($amt, 0, ',', '.'),
                'total_amount_formatted' => 'Rp ' . number_format((float) ($trx?->total_amount ?? 0), 0, ',', '.'),
                'remaining_formatted' => 'Rp ' . number_format($rem, 0, ',', '.'),
                'exceeds_remaining' => $exceeds,
                'verification_status' => $payment->verification_status,
                'verification_notes' => $payment->verification_notes ?? '',
                'is_pending' => $isPending,
                'paid_at_formatted' => $payment->paid_at ? $payment->paid_at->translatedFormat('d M Y, H:i') . ' WIB' : '-',
                'proof_url' => $payment->proof_file ? route("{$currentRoutePrefix}.payments.proof", $payment) : null,
                'verify_url' => route("{$currentRoutePrefix}.payments.verify", $payment),
                'show_url' => route("{$currentRoutePrefix}.payments.show", $payment),
                'transaction_show_url' => $trx ? route("{$currentRoutePrefix}.transactions.show", $trx) : null,
            ],
        ];
    })->all();
@endphp

<x-layouts::app title="Verifikasi Pembayaran">
    <div
        class="space-y-6"
        x-data="{
            paymentsMap: {{ Js::from($paymentsPayloadMap) }},
            selectedPayment: null,
            sheetOpen: false,
            showReject: false,
            rejectionNotes: '',
            isSubmitting: false,

            openPaymentSheet(id) {
                this.selectedPayment = this.paymentsMap[id] || null;
                if (!this.selectedPayment) return;
                this.showReject = false;
                this.rejectionNotes = '';
                this.sheetOpen = true;
            },
            closePaymentSheet() {
                this.sheetOpen = false;
            }
        }"
    >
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

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 p-4 sm:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="payments-queue-heading" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Antrean Bukti Pembayaran</h2>
                            @if ($pendingCount > 0)
                                <x-ui.badge tone="warning" size="xs" dot>
                                    {{ $pendingCount }} Menunggu
                                </x-ui.badge>
                            @endif
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">Bukti yang paling lama menunggu ditampilkan paling atas.</p>
                    </div>

                    <search class="block w-full sm:w-72">
                        <form method="GET" action="{{ route("{$currentRoutePrefix}.payments.index") }}">
                            <input type="hidden" name="status" value="{{ $statusFilter }}">
                            <div class="relative">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                                    <x-lucide-search class="size-4" aria-hidden="true" />
                                </div>
                                <input
                                    type="search"
                                    name="search"
                                    aria-label="Cari kode nota atau nama pelanggan"
                                    value="{{ $search }}"
                                    spellcheck="false"
                                    autocomplete="off"
                                    enterkeyhint="search"
                                    placeholder="Cari kode nota atau nama pelanggan..."
                                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 {{ $search !== '' ? 'pr-11' : 'pr-4' }} text-base text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                >
                                @if ($search !== '')
                                    <a
                                        href="{{ route("{$currentRoutePrefix}.payments.index", ['status' => $statusFilter]) }}"
                                        class="absolute inset-y-0 right-0 inline-flex size-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
                                        title="Hapus pencarian"
                                        aria-label="Hapus pencarian"
                                    >
                                        <x-lucide-x class="size-4" aria-hidden="true" />
                                    </a>
                                @endif
                            </div>
                        </form>
                    </search>
                </div>

                <x-ui.tabs variant="segmented" aria-label="Filter status verifikasi pembayaran" class="mt-4 grid! w-full grid-cols-2 sm:inline-flex! sm:w-auto">
                    @foreach ($tabs as $value => $tab)
                        <x-ui.tab
                            :href="route($currentRoutePrefix . '.payments.index', array_filter(['status' => $value, 'search' => $search]))"
                            :active="$statusFilter === $value"
                            :badge="$tab['count']"
                            class="w-full justify-center sm:w-auto"
                        >
                            {{ $tab['label'] }}
                        </x-ui.tab>
                    @endforeach
                </x-ui.tabs>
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
                                <th scope="col" class="px-4 py-3">Diunggah</th>
                                <th scope="col" class="px-4 py-3">Nota &amp; Pelanggan</th>
                                <th scope="col" class="px-4 py-3">Metode</th>
                                <th scope="col" class="px-4 py-3 text-right">Nominal</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($payments as $payment)
                                <tr class="cursor-pointer transition-colors hover:bg-brand-50/30" @click="openPaymentSheet({{ $payment->id }})">
                                    <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs tabular-nums text-slate-600">
                                        {{ $payment->paid_at?->format('d M Y, H:i') ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <button
                                            type="button"
                                            @click.stop="openPaymentSheet({{ $payment->id }})"
                                            class="rounded text-left font-mono text-sm font-bold text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                        >
                                            {{ $payment->transaction?->transaction_code ?? '-' }}
                                        </button>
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
                                    <td class="whitespace-nowrap px-4 py-3.5 text-right" @click.stop>
                                        <x-ui.button
                                            :href="route($currentRoutePrefix . '.payments.show', $payment)"
                                            :variant="$payment->isPendingVerification() ? 'primary' : 'soft'"
                                            size="row"
                                            @click.stop.prevent="openPaymentSheet({{ $payment->id }})"
                                        >
                                            <x-lucide-eye class="size-3.5" aria-hidden="true" />
                                            <span>{{ $payment->isPendingVerification() ? 'Tinjau' : 'Detail' }}</span>
                                        </x-ui.button>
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
                            class="cursor-pointer space-y-3 p-4 transition-colors hover:bg-brand-50/30 sm:p-5"
                            @click="openPaymentSheet({{ $payment->id }})"
                        >
                            {{-- Baris 1: Kode Nota & Status Verifikasi --}}
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="min-w-0 flex-1">
                                    <button
                                        type="button"
                                        @click.stop="openPaymentSheet({{ $payment->id }})"
                                        class="rounded text-left font-mono text-sm font-bold tracking-tight text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                    >
                                        {{ $payment->transaction?->transaction_code ?? '-' }}
                                    </button>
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

                            {{-- Baris 3: Nominal & Tombol Aksi --}}
                            <div class="flex items-center justify-between gap-2 border-t border-slate-100 pt-3" @click.stop>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs text-slate-500">Nominal Bukti</p>
                                    <p class="font-mono text-sm font-bold tabular-nums text-slate-900">
                                        <x-ui.money :value="$payment->amount" />
                                    </p>
                                </div>

                                <x-ui.button
                                    :href="route($currentRoutePrefix . '.payments.show', $payment)"
                                    :variant="$payment->isPendingVerification() ? 'primary' : 'soft'"
                                    size="sm"
                                    @click.stop.prevent="openPaymentSheet({{ $payment->id }})"
                                    class="min-h-10 pointer-coarse:min-h-11 shrink-0 whitespace-nowrap px-3.5 text-xs"
                                >
                                    <x-lucide-eye class="size-3.5 shrink-0" aria-hidden="true" />
                                    <span>{{ $payment->isPendingVerification() ? 'Tinjau' : 'Detail' }}</span>
                                </x-ui.button>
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
                            <x-ui.button :href="route($currentRoutePrefix . '.payments.index', ['status' => $statusFilter])" variant="secondary" size="sm">
                                Hapus Pencarian
                            </x-ui.button>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- Slide-Over Sheet Drawer: Verifikasi Pembayaran --}}
        <x-ui.sheet show="sheetOpen" name="payment-verification" maxWidth="xl">
            <x-slot:header>
                <div class="flex w-full min-w-0 items-start justify-between gap-3 pr-1">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span id="payment-verification-title" class="font-mono text-base font-bold tracking-tight text-slate-900" x-text="selectedPayment?.transaction_code"></span>
                            <template x-if="selectedPayment?.verification_status === 'Menunggu Verifikasi'">
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/20">
                                    Menunggu
                                </span>
                            </template>
                            <template x-if="selectedPayment?.verification_status === 'Terverifikasi'">
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                    Terverifikasi
                                </span>
                            </template>
                            <template x-if="selectedPayment?.verification_status === 'Ditolak'">
                                <span class="inline-flex items-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-600/20">
                                    Ditolak
                                </span>
                            </template>
                        </div>
                        <p class="mt-0.5 font-mono text-xs tabular-nums text-slate-500" x-text="'Diunggah: ' + (selectedPayment?.paid_at_formatted || '-')"></p>
                    </div>

                    <div class="shrink-0 text-right">
                        <span class="font-mono text-base font-bold tabular-nums text-slate-900" x-text="selectedPayment?.amount_formatted"></span>
                        <span class="block text-xs text-slate-500" x-text="(selectedPayment?.method || '') + ' (' + (selectedPayment?.payment_type || '') + ')'"></span>
                    </div>
                </div>
            </x-slot:header>

            <div class="space-y-5 text-sm">
                {{-- 1. Pratinjau Foto Bukti Pembayaran --}}
                <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Bukti Transfer / Struk QRIS</span>
                        <template x-if="selectedPayment?.proof_url">
                            <a
                                :href="selectedPayment?.proof_url"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                            >
                                <x-lucide-zoom-in class="size-3.5" aria-hidden="true" />
                                <span>Buka Ukuran Penuh</span>
                            </a>
                        </template>
                    </div>

                    <template x-if="selectedPayment?.proof_url">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                            <a :href="selectedPayment?.proof_url" target="_blank" rel="noopener" class="block focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600">
                                <img
                                    :src="selectedPayment?.proof_url"
                                    alt="Foto Bukti Pembayaran"
                                    width="640"
                                    height="480"
                                    loading="lazy"
                                    class="mx-auto max-h-80 w-full object-contain"
                                />
                            </a>
                        </div>
                    </template>
                    <template x-if="!selectedPayment?.proof_url">
                        <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-xs text-slate-500">
                            Pembayaran ini tidak memiliki berkas bukti digital.
                        </div>
                    </template>
                </div>

                {{-- 2. Ringkasan Tagihan & Pelanggan --}}
                <div class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <span class="block text-xs font-bold uppercase tracking-wider text-slate-600">Rincian Finansial Nota</span>

                    <div class="grid grid-cols-2 gap-2.5 text-center text-xs">
                        <div class="rounded-xl border border-slate-200 bg-white p-2.5">
                            <span class="block font-medium text-slate-500">Total Tagihan</span>
                            <span class="mt-0.5 block font-mono text-sm font-bold tabular-nums text-slate-900" x-text="selectedPayment?.total_amount_formatted"></span>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white p-2.5">
                            <span class="block font-medium text-slate-500">Sisa Tagihan</span>
                            <span class="mt-0.5 block font-mono text-sm font-bold tabular-nums text-amber-800" x-text="selectedPayment?.remaining_formatted"></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 border-t border-slate-200/80 pt-3 text-xs sm:grid-cols-2">
                        <div class="min-w-0">
                            <span class="block text-slate-500">Nama Pelanggan</span>
                            <span class="mt-0.5 block truncate font-semibold text-slate-900" x-text="selectedPayment?.customer_name"></span>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-slate-500">WhatsApp</span>
                            <span class="mt-0.5 block font-mono font-semibold tabular-nums text-slate-900" x-text="selectedPayment?.customer_phone"></span>
                        </div>
                    </div>

                    <template x-if="selectedPayment?.verification_status === 'Ditolak' && selectedPayment?.verification_notes">
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800">
                            <span class="font-bold">Alasan Penolakan:</span>
                            <p class="mt-0.5 break-words" x-text="selectedPayment?.verification_notes"></p>
                        </div>
                    </template>
                </div>

                {{-- 3. Keputusan Verifikasi --}}
                <template x-if="selectedPayment?.is_pending">
                    <div class="space-y-3.5 rounded-2xl border border-brand-200 bg-brand-50/30 p-4">
                        <div>
                            <h3 class="text-sm font-bold tracking-tight text-slate-900">Keputusan Verifikasi Kasir</h3>
                            <p class="mt-0.5 text-xs text-slate-600">Cocokkan nominal dan mutasi rekening/QRIS sebelum menyetujui.</p>
                        </div>

                        <template x-if="selectedPayment?.exceeds_remaining">
                            <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                                Nominal bukti melebihi sisa tagihan saat ini. Pembayaran ini tidak dapat disetujui. Tolak dan hubungi pelanggan.
                            </div>
                        </template>

                        {{-- Tombol Setujui atau Tolak --}}
                        <div x-show="!showReject" class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <form :action="selectedPayment?.verify_url" method="POST" class="w-full" @submit="isSubmitting = true">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="verification_status" value="Terverifikasi">
                                <button
                                    type="submit"
                                    :disabled="selectedPayment?.exceeds_remaining || isSubmitting"
                                    class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:pointer-events-none disabled:opacity-50 cursor-pointer"
                                >
                                    <x-lucide-check class="size-4 shrink-0" aria-hidden="true" />
                                    <span>Setujui Pembayaran</span>
                                </button>
                            </form>

                            <button
                                type="button"
                                @click="showReject = true"
                                :disabled="isSubmitting"
                                class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl border border-rose-300 bg-rose-50 px-4 py-2.5 text-sm font-bold text-rose-700 transition hover:bg-rose-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 disabled:pointer-events-none disabled:opacity-50 cursor-pointer"
                            >
                                <x-lucide-x class="size-4 shrink-0" aria-hidden="true" />
                                <span>Tolak Bukti</span>
                            </button>
                        </div>

                        {{-- Form Alasan Tolak --}}
                        <form
                            x-show="showReject"
                            x-cloak
                            :action="selectedPayment?.verify_url"
                            method="POST"
                            class="space-y-3"
                            @submit="isSubmitting = true"
                        >
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="verification_status" value="Ditolak">

                            <div>
                                <label for="drawer_notes" class="mb-1 block text-xs font-bold text-slate-700 sm:text-sm">
                                    Alasan Penolakan <span class="text-rose-600" aria-hidden="true">*</span>
                                </label>
                                <textarea
                                    id="drawer_notes"
                                    name="verification_notes"
                                    x-model="rejectionNotes"
                                    rows="3"
                                    required
                                    placeholder="Contoh: Nominal transfer kurang, foto buram, atau dana belum masuk mutasi."
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-base text-slate-900 placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                ></textarea>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    @click="showReject = false"
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    :disabled="isSubmitting"
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-rose-600 px-3 py-2 text-sm font-bold text-white transition hover:bg-rose-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 disabled:pointer-events-none disabled:opacity-50 cursor-pointer"
                                >
                                    Konfirmasi Tolak
                                </button>
                            </div>
                        </form>
                    </div>
                </template>
            </div>

            <x-slot:footer>
                <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center justify-center gap-3 sm:justify-start">
                        <a
                            :href="selectedPayment?.show_url"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-2 text-xs font-semibold text-slate-700 transition hover:text-slate-900 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm"
                        >
                            <x-lucide-external-link class="size-3.5 shrink-0 text-slate-500" aria-hidden="true" />
                            <span>Halaman Penuh</span>
                        </a>
                        <template x-if="selectedPayment?.transaction_show_url">
                            <a
                                :href="selectedPayment?.transaction_show_url"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-lg px-2 text-xs font-semibold text-brand-700 transition hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm"
                            >
                                <x-lucide-receipt class="size-3.5 shrink-0" aria-hidden="true" />
                                <span>Lihat Nota</span>
                            </a>
                        </template>
                    </div>

                    <button
                        type="button"
                        @click="closePaymentSheet()"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:w-auto cursor-pointer"
                    >
                        Tutup
                    </button>
                </div>
            </x-slot:footer>
        </x-ui.sheet>
    </div>
</x-layouts::app>
