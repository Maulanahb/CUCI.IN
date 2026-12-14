@php
    $inApp = $isAppLayout ?? auth()->check();
    $isStaffOrAdmin = in_array(auth()->user()?->role, ['admin', 'staff'], true);
    $requiresPhoneVerification = $requiresPhoneVerification ?? false;
    $phoneLast4 = $phoneLast4 ?? '';
    $searchContainerClass = $inApp ? 'w-full' : 'mx-auto max-w-2xl';
    $resultContainerClass = $inApp ? 'w-full' : 'mx-auto max-w-3xl';
@endphp

{{-- Form Pencarian Nota --}}
<search class="block {{ $searchContainerClass }} rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 print:hidden">
    <form method="GET" action="{{ route('transactions.lookup') }}" class="space-y-3.5">
        <div class="grid grid-cols-1 gap-3 {{ $isStaffOrAdmin ? '' : 'sm:grid-cols-12' }}">
            <div class="{{ $isStaffOrAdmin ? '' : 'sm:col-span-7' }}">
                <label for="code" class="mb-1.5 block text-xs font-bold text-slate-700">
                    Masukkan Kode Transaksi / Nomor Nota
                </label>
                <div class="relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                        <x-lucide-receipt class="size-4" aria-hidden="true" />
                    </div>
                    <input
                        type="text"
                        id="code"
                        name="code"
                        value="{{ $code }}"
                        required
                        @if (! $searched && ! $requiresPhoneVerification) autofocus @endif
                        spellcheck="false"
                        autocomplete="off"
                        autocapitalize="characters"
                        enterkeyhint="{{ $isStaffOrAdmin ? 'search' : 'next' }}"
                        aria-describedby="lookup-code-help"
                        placeholder="Contoh: TRX-0001"
                        class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 pr-4 font-mono text-base font-semibold uppercase tracking-wider text-slate-900 placeholder:font-sans placeholder:font-normal placeholder:normal-case placeholder:tracking-normal placeholder:text-slate-500 transition focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                    >
                </div>
            </div>

            @if (! $isStaffOrAdmin)
                <div class="sm:col-span-5">
                    <label for="lookup-phone-last-4" class="mb-1.5 block text-xs font-bold text-slate-700">
                        4 Digit Terakhir No. HP
                        @guest
                            <span class="text-rose-600" aria-hidden="true">*</span>
                        @else
                            <span class="font-normal text-slate-500">(bila bukan nota sendiri)</span>
                        @endguest
                    </label>
                    <div class="relative">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                            <x-lucide-phone class="size-4" aria-hidden="true" />
                        </div>
                        <input
                            type="text"
                            id="lookup-phone-last-4"
                            name="phone_last_4"
                            value="{{ $phoneLast4 }}"
                            maxlength="4"
                            pattern="\d{4}"
                            inputmode="numeric"
                            autocomplete="off"
                            enterkeyhint="search"
                            @guest required @endguest
                            @if ($requiresPhoneVerification) autofocus @endif
                            aria-describedby="lookup-code-help"
                            placeholder="Contoh: 7890"
                            class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 pr-4 font-mono text-base font-semibold tracking-widest text-slate-900 placeholder:font-sans placeholder:font-normal placeholder:tracking-normal placeholder:text-slate-500 transition focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                        >
                    </div>
                </div>
            @endif
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <p id="lookup-code-help" class="text-xs text-slate-500">
                @if ($isStaffOrAdmin)
                    *Nomor nota tercantum di bagian atas struk fisik atau pesan WhatsApp konfirmasi.
                @else
                    *Masukkan kode nota + 4 digit terakhir HP terdaftar, atau pindai QR Code pada struk fisik untuk akses instan.
                @endif
            </p>
            <div class="flex w-full shrink-0 items-center gap-2 sm:w-auto">
                <button
                    type="button"
                    id="btn-scan-qr"
                    onclick="openQrScannerModal()"
                    class="inline-flex min-h-11 flex-1 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-slate-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:flex-initial sm:px-4 cursor-pointer"
                >
                    <x-lucide-qr-code class="size-4 shrink-0 text-brand-600" aria-hidden="true" />
                    <span>Pindai QR</span>
                </button>
                <x-ui.button
                    type="submit"
                    variant="primary"
                    class="min-h-11 flex-1 whitespace-nowrap px-3.5 sm:flex-initial sm:px-6"
                >
                    <x-lucide-search class="size-4 shrink-0" aria-hidden="true" />
                    <span>Cek Transaksi</span>
                </x-ui.button>
            </div>
        </div>

        {{-- Riwayat Pencarian Terakhir (LocalStorage) --}}
        <div id="recent-searches-box" class="hidden border-t border-slate-100 pt-3 text-xs">
            <div class="flex items-center justify-between gap-2">
                <span class="font-medium text-slate-500">Pencarian Terakhir:</span>
                <button
                    type="button"
                    onclick="clearRecentSearches()"
                    class="inline-flex min-h-8 pointer-coarse:min-h-11 items-center gap-1.5 rounded-lg border border-rose-200 bg-rose-50/70 px-2.5 py-1 text-xs font-semibold text-rose-700 transition hover:border-rose-300 hover:bg-rose-100 hover:text-rose-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 cursor-pointer"
                >
                    <x-lucide-trash-2 class="size-3.5 shrink-0" aria-hidden="true" />
                    <span>Hapus Riwayat</span>
                </button>
            </div>
            <div id="recent-searches-chips" class="mt-2 flex flex-wrap gap-1.5"></div>
        </div>
    </form>
</search>

{{-- Modal Pemindai Kamera QR Code (Native <dialog>) --}}
<dialog
    id="qr-scanner-modal"
    closedby="any"
    aria-labelledby="qr-scanner-title"
    class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 text-slate-800 overscroll-contain backdrop:overflow-hidden backdrop:overscroll-contain backdrop:bg-slate-900/60"
>
    <div class="space-y-4 p-5 sm:p-6">
        {{-- Header Modal --}}
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                    <x-lucide-qr-code class="size-5" aria-hidden="true" />
                </div>
                <div>
                    <h2 id="qr-scanner-title" class="text-sm font-bold text-slate-900">Pindai QR Nota</h2>
                    <p class="text-xs text-slate-500">Arahkan kamera ke QR Code di struk fisik</p>
                </div>
            </div>
            <button
                type="button"
                onclick="closeQrScannerModal()"
                class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                aria-label="Tutup pemindai"
            >
                <x-lucide-x class="size-5" aria-hidden="true" />
            </button>
        </div>

        {{-- Area Viewport Kamera --}}
        <div class="relative flex aspect-square items-center justify-center overflow-hidden rounded-xl bg-slate-950">
            <div id="qr-scanner-view" class="h-full w-full"></div>

            {{-- Loading & Placeholder State --}}
            <div id="qr-scanner-loading" class="absolute inset-0 flex flex-col items-center justify-center gap-2 bg-slate-900 p-4 text-center text-xs text-white">
                <x-lucide-loader-2 class="size-6 animate-spin text-brand-400" aria-hidden="true" />
                <span>Menyiapkan modul kamera...</span>
            </div>
        </div>

        {{-- Pesan Error Jika Akses Ditolak --}}
        <div id="qr-scanner-error" role="alert" class="hidden flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
            <x-lucide-camera-off class="mt-0.5 size-4 shrink-0 text-rose-600" aria-hidden="true" />
            <span id="qr-scanner-error-text">Tidak dapat mengakses kamera. Pastikan izin kamera telah diberikan di browser.</span>
        </div>

        {{-- Footer & Tombol Aksi --}}
        <div class="flex items-center justify-between gap-2 pt-2">
            <button
                type="button"
                id="btn-switch-camera"
                onclick="switchCamera()"
                class="hidden inline-flex min-h-11 items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
            >
                <x-lucide-refresh-cw class="size-3.5" aria-hidden="true" />
                <span>Ganti Kamera</span>
            </button>
            <div class="ml-auto">
                <button
                    type="button"
                    onclick="closeQrScannerModal()"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                >
                    <x-lucide-camera-off class="size-3.5 text-slate-500" aria-hidden="true" />
                    <span>Tutup</span>
                </button>
            </div>
        </div>
    </div>
</dialog>

{{-- Prompt Verifikasi 4 Digit HP (Zero Oracle) --}}
@if ($requiresPhoneVerification && ! $transaction)
    <div role="status" class="{{ $searchContainerClass }} space-y-2 rounded-2xl border border-brand-200 bg-brand-50/70 p-5 text-center print:hidden">
        <div class="mx-auto flex size-11 items-center justify-center rounded-2xl bg-brand-100 text-brand-700">
            <x-lucide-shield-check class="size-5" aria-hidden="true" />
        </div>
        <h2 class="text-sm font-bold text-slate-900">Verifikasi 4 Digit Terakhir Nomor HP</h2>
        <p class="mx-auto max-w-md text-xs leading-relaxed text-slate-600">
            Untuk melindungi privasi pesanan <strong class="font-mono font-bold text-slate-900">{{ $code }}</strong>, masukkan 4 digit terakhir nomor WhatsApp/HP yang didaftarkan di kasir pada kolom di atas, atau pindai QR Code pada struk fisik.
        </p>
    </div>
@endif

{{-- Hasil Pencarian: Data Tidak Ditemukan --}}
@if ($searched && ! $transaction)
    <div class="{{ $searchContainerClass }} space-y-3 rounded-2xl border border-rose-200 bg-rose-50/80 p-5 text-center print:hidden">
        <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-rose-100 text-rose-600">
            <x-lucide-alert-triangle class="size-6" aria-hidden="true" />
        </div>
        <div class="space-y-1">
            <h2 class="text-sm font-bold text-rose-900">Transaksi Tidak Ditemukan</h2>
            <p class="mx-auto max-w-md text-xs leading-relaxed text-rose-700">
                Nomor nota <strong class="font-mono font-bold">{{ $code }}</strong> belum tercatat di sistem kami. Pastikan nomor nota sudah sesuai dengan struk fisikmu, atau tanyakan langsung ke kasir jika pakaian baru saja diserahkan.
            </p>
        </div>
        <div class="flex items-center justify-center gap-3 pt-1 text-xs">
            <x-ui.button
                :href="route('transactions.lookup')"
                variant="secondary"
                size="md"
            >
                <x-lucide-search class="size-4" aria-hidden="true" />
                <span>Coba Nomor Lain</span>
            </x-ui.button>
        </div>
    </div>
@endif

{{-- Hasil Pencarian: Data Ditemukan --}}
@if ($transaction)
    @php
        $statusOrder = ['Diterima' => 1, 'Diproses' => 2, 'Selesai' => 3, 'Diambil' => 4];
        $currentStep = $statusOrder[$transaction->status->value] ?? 1;
        $isCanceled = $transaction->status->value === 'Dibatalkan';
        $authUser = auth()->user();

        $isOwningCustomer = ! $isCanceled
            && $authUser !== null
            && $authUser->role === 'customer'
            && $authUser->customer !== null
            && $transaction->customer_id === $authUser->customer->id;

        $existingComplaint = $isOwningCustomer
            ? $transaction->complaints->sortByDesc('id')->first()
            : null;

        $canCustomerSubmitComplaint = Route::has('customer.complaints.create')
            && $isOwningCustomer
            && $existingComplaint === null;

        $canViewExistingComplaint = Route::has('customer.complaints.show')
            && $isOwningCustomer
            && $existingComplaint !== null;

        $needsProfileCompletion = ! $isCanceled
            && $authUser !== null
            && $authUser->role === 'customer'
            && $authUser->customer === null
            && Route::has('auth.google.complete-profile');

        $shouldPromptLoginForComplaint = ! $isCanceled
            && $authUser === null
            && Route::has('login');
    @endphp

    <div class="{{ $resultContainerClass }} space-y-6">
        @if (session('payment_proof_success'))
            <div role="status" class="flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/90 p-4 text-xs font-semibold text-emerald-900 print:hidden">
                <x-lucide-check-circle class="mt-0.5 size-5 shrink-0 text-emerald-600" aria-hidden="true" />
                <div class="space-y-0.5">
                    <p class="font-bold text-emerald-950">Bukti Pembayaran Terkirim!</p>
                    <p class="text-emerald-800">{{ session('payment_proof_success') }}</p>
                </div>
            </div>
        @endif

        {{-- 1. Stepper Timeline Status Laundry --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <div class="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Status Cucian</span>
                    <div class="mt-0.5 flex items-center gap-2">
                        <h2 class="text-lg font-extrabold text-slate-900">{{ $transaction->status->value }}</h2>
                        @if ($isCanceled)
                            <span class="rounded bg-rose-100 px-2 py-0.5 text-xs font-bold uppercase text-rose-700">Dibatalkan</span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        @switch($transaction->status->value)
                            @case('Diterima')
                                Pakaian sudah ditimbang &amp; antre masuk mesin cuci.
                                @break
                            @case('Diproses')
                                Pakaianmu sedang dicuci, dikeringkan, atau disetrika rapi.
                                @break
                            @case('Selesai')
                                Cucian sudah selesai dan wangi, siap diambil di outlet.
                                @break
                            @case('Diambil')
                                Pakaian sudah diserahkan. Terima kasih telah mempercayakan pakaianmu di CUCI.IN!
                                @break
                            @case('Dibatalkan')
                                Pesanan cucian ini telah dibatalkan.
                                @break
                            @default
                                Status cucian sedang diperbarui oleh kasir.
                        @endswitch
                    </p>
                </div>
                <div class="shrink-0 text-left sm:text-right">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Perkiraan Selesai</span>
                    <p class="text-xs font-bold tabular-nums text-slate-800 sm:text-sm">
                        {{ $transaction->estimated_completed_at ? $transaction->estimated_completed_at->translatedFormat('d F Y, H:i') . ' WIB' : 'Sedang dijadwalkan kasir' }}
                    </p>
                    @if ($transaction->estimated_completed_at)
                        @if (in_array($transaction->status->value, ['Selesai', 'Diambil']))
                            <p class="mt-0.5 text-xs font-semibold text-emerald-600">Pakaian sudah siap diambil</p>
                        @elseif ($transaction->estimated_completed_at->isPast())
                            <div class="mt-0.5">
                                <x-ui.badge tone="warning" size="xs" dot pulse>
                                    Sedang dipercepat kasir (~terlewat {{ $transaction->estimated_completed_at->diffForHumans(null, true) }})
                                </x-ui.badge>
                            </div>
                        @else
                            <p class="mt-0.5 text-xs font-medium text-brand-700">
                                {{ $transaction->estimated_completed_at->diffForHumans() }}
                            </p>
                        @endif
                    @endif
                </div>
            </div>

            {{-- Visual Stepper Component --}}
            <div class="pt-5 pb-1">
                <x-ui.stepper
                    :steps="['Diterima', 'Diproses', 'Selesai', 'Diambil']"
                    :current="$currentStep"
                    :isCanceled="$isCanceled"
                />
            </div>
        </div>

        {{-- 2. Detail Rincian Nota & Pelanggan --}}
        <div class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            {{-- Header Info Transaksi --}}
            <div class="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Nomor Nota Transaksi</span>
                    <div class="mt-0.5 flex flex-wrap items-center gap-2">
                        <h2 class="font-mono text-base font-extrabold tracking-tight tabular-nums text-slate-900 sm:text-lg">
                            {{ $transaction->transaction_code }}
                        </h2>
                        <button
                            type="button"
                            id="btn-copy-link"
                            onclick="copyTrackingLink()"
                            data-url="{{ $transaction->public_lookup_url }}"
                            class="inline-flex min-h-8 pointer-coarse:min-h-11 items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer print:hidden"
                        >
                            <x-lucide-copy id="icon-copy" class="size-3.5 text-slate-500" aria-hidden="true" />
                            <x-lucide-check id="icon-copied" class="hidden size-3.5 text-emerald-600" aria-hidden="true" />
                            <span id="text-copy">Salin Tautan</span>
                        </button>
                        <span id="copy-link-status" class="sr-only" role="status" aria-live="polite"></span>
                    </div>
                </div>
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Nama Pelanggan</span>
                    <p class="mt-0.5 text-xs font-bold text-slate-800 sm:text-sm">
                        {{ $maskedCustomerName }}
                    </p>
                    <p class="mt-0.5 text-xs text-slate-500">Nama disamarkan untuk perlindungan privasi.</p>
                </div>
            </div>

            {{-- Detail Layanan & Berat --}}
            <div>
                <h3 id="lookup-services-heading" class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-600">
                    Rincian Layanan &amp; Cucian
                </h3>

                {{-- Tampilan Mobile: Kartu Item Struk Bertumpuk (<640px) --}}
                <div class="divide-y divide-slate-100 rounded-xl border border-slate-100 bg-slate-50/50 sm:hidden">
                    @forelse ($transaction->details as $detail)
                        <div class="space-y-1 p-3.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold leading-snug text-slate-900">
                                        {{ $detail->service?->name ?? 'Layanan Laundry' }}
                                    </p>
                                    @if ($detail->service?->description)
                                        <p class="mt-0.5 text-xs font-normal leading-tight text-slate-500">
                                            {{ $detail->service->description }}
                                        </p>
                                    @endif
                                </div>
                                <span class="shrink-0 font-mono text-xs font-bold tabular-nums text-slate-900">
                                    Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between pt-0.5 text-xs text-slate-500">
                                <span class="tabular-nums">{{ rtrim(rtrim(number_format((float) $detail->weight, 2, ',', '.'), '0'), ',') }} {{ $detail->service?->unit === 'meter' ? 'm²' : ($detail->service?->unit ?? 'kg') }}</span>
                                <span class="tabular-nums">@ Rp {{ number_format($detail->unit_price, 0, ',', '.') }}/{{ $detail->service?->unit === 'meter' ? 'm²' : ($detail->service?->unit ?? 'kg') }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="p-4 text-center text-xs text-slate-500">
                            Detail layanan belum dimasukkan.
                        </div>
                    @endforelse
                </div>

                {{-- Tampilan Desktop: Tabel Lengkap (>=640px) --}}
                <div
                    tabindex="0"
                    role="region"
                    aria-labelledby="lookup-services-heading"
                    class="hidden overflow-x-auto rounded-xl border border-slate-200/80 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 sm:block"
                >
                    <table class="w-full text-left text-xs">
                        <caption class="sr-only">Rincian layanan transaksi {{ $transaction->transaction_code }}</caption>
                        <thead class="border-b border-slate-200 bg-slate-50/70 text-xs font-bold uppercase text-slate-600">
                            <tr>
                                <th scope="col" class="p-3">Layanan</th>
                                <th scope="col" class="p-3">Berat</th>
                                <th scope="col" class="p-3">Tarif</th>
                                <th scope="col" class="p-3 text-right">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse ($transaction->details as $detail)
                                <tr>
                                    <td class="p-3 font-semibold text-slate-900">
                                        {{ $detail->service?->name ?? 'Layanan Laundry' }}
                                        @if ($detail->service?->description)
                                            <p class="text-xs font-normal text-slate-500">{{ $detail->service->description }}</p>
                                        @endif
                                    </td>
                                    <td class="p-3 font-mono tabular-nums">{{ rtrim(rtrim(number_format((float) $detail->weight, 2, ',', '.'), '0'), ',') }} {{ $detail->service?->unit === 'meter' ? 'm²' : ($detail->service?->unit ?? 'kg') }}</td>
                                    <td class="p-3 font-mono tabular-nums text-slate-500">Rp {{ number_format($detail->unit_price, 0, ',', '.') }}</td>
                                    <td class="p-3 text-right font-mono font-bold tabular-nums text-slate-900">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="p-4 text-center text-xs text-slate-500">
                                        Detail layanan belum dimasukkan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Ringkasan Pembayaran & Total --}}
            <div class="space-y-3 rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-600">Total Tagihan</span>
                    <span class="font-mono text-base font-extrabold tabular-nums text-slate-900 sm:text-lg">
                        Rp {{ number_format($transaction->total_amount, 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex items-center justify-between border-t border-slate-200/60 pt-2.5">
                    <span class="text-xs font-semibold text-slate-600">Status Pembayaran</span>
                    <div>
                        @php
                            $waitingForVerification = $paymentSummary['status'] === 'Belum Bayar'
                                && ($paymentSummary['pending_amount'] ?? 0) > 0;
                        @endphp
                        <x-ui.payment-badge :status="$waitingForVerification ? 'Menunggu Verifikasi' : $paymentSummary['status']" size="sm" />
                    </div>
                </div>

                @if ($paymentSummary['status'] === 'DP')
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span>Uang Muka (DP):</span>
                        <span class="font-mono font-semibold tabular-nums text-slate-700">Rp {{ number_format($paymentSummary['total_paid'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center justify-between text-xs font-semibold text-rose-600">
                        <span>Sisa Tagihan yang Harus Dibayar:</span>
                        <span class="font-mono tabular-nums">Rp {{ number_format($paymentSummary['remaining_amount'], 0, ',', '.') }}</span>
                    </div>
                @elseif ($paymentSummary['status'] === 'Belum Bayar' && ! $waitingForVerification)
                    <div class="pt-0.5 text-xs {{ ! empty($paymentSummary['latest_rejected_payment']) ? 'font-medium text-rose-700' : 'text-slate-500' }}">
                        @if (! empty($paymentSummary['latest_rejected_payment']))
                            Bukti pembayaran sebelumnya ditolak oleh kasir. Silakan periksa alasan penolakan di bawah dan unggah ulang bukti yang valid.
                        @else
                            Belum ada pembayaran tercatat. Pelunasan dapat diselesaikan di meja kasir saat pengambilan pakaian.
                        @endif
                    </div>
                @elseif ($paymentSummary['status'] === 'Lunas')
                    <div class="pt-0.5 text-xs font-medium text-emerald-700">
                        Tagihan telah lunas. Kamu bisa langsung mengambil pakaian tanpa transaksi tambahan.
                    </div>
                @elseif ($paymentSummary['status'] === 'Perlu Refund')
                    <div class="pt-0.5 text-xs font-medium text-amber-800">
                        Transaksi dibatalkan. Tercatat pembayaran Rp {{ number_format($paymentSummary['total_paid'], 0, ',', '.') }} yang perlu diproses pengembalian dana oleh kasir.
                    </div>
                @elseif ($paymentSummary['status'] === 'Dibatalkan')
                    <div class="pt-0.5 text-xs text-slate-500">
                        Transaksi dibatalkan dan tidak memiliki tagihan aktif.
                    </div>
                @endif

                @if ($paymentSummary['latest_payment'])
                    <div class="border-t border-slate-200/40 pt-2 text-xs text-slate-500">
                        Metode Pembayaran: <strong class="text-slate-600">{{ $paymentSummary['latest_payment']->method }}</strong>
                        &middot; Waktu Bayar: <span class="tabular-nums">{{ $paymentSummary['latest_payment']->paid_at ? $paymentSummary['latest_payment']->paid_at->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- Status Pembayaran Menunggu Verifikasi --}}
        @if (($paymentSummary['pending_amount'] ?? 0) > 0)
            <div class="flex items-start gap-3.5 rounded-2xl border border-amber-200 bg-amber-50/80 p-4 sm:p-5 print:hidden">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <x-lucide-clock class="size-5" aria-hidden="true" />
                </div>
                <div class="space-y-0.5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-amber-950">Bukti Pembayaran Sedang Diverifikasi</h2>
                    <p class="text-xs leading-relaxed text-amber-900">
                        Ada bukti transfer sebesar <strong class="font-mono font-bold tabular-nums">Rp {{ number_format($paymentSummary['pending_amount'], 0, ',', '.') }}</strong> yang sedang diperiksa oleh kasir. Status nota akan otomatis terupdate setelah pembayaran disetujui.
                    </p>
                </div>
            </div>
        @endif

        {{-- Status Bukti Pembayaran Ditolak --}}
        @if (! empty($paymentSummary['latest_rejected_payment']))
            @php
                $rejectedPayment = $paymentSummary['latest_rejected_payment'];
            @endphp
            <div role="alert" class="flex items-start gap-3.5 rounded-2xl border border-rose-200 bg-rose-50/90 p-4 sm:p-5 print:hidden">
                <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                    <x-lucide-alert-circle class="size-5" aria-hidden="true" />
                </div>
                <div class="space-y-1">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-rose-950">Bukti Pembayaran Sebelumnya Ditolak</h2>
                    <p class="text-xs leading-relaxed text-rose-900">
                        Bukti {{ $rejectedPayment->method }} sebesar <strong class="font-mono font-bold tabular-nums">Rp {{ number_format($rejectedPayment->amount, 0, ',', '.') }}</strong>
                        @if ($rejectedPayment->verified_at)
                            ({{ $rejectedPayment->verified_at->translatedFormat('d M Y, H:i') }} WIB)
                        @endif
                        ditolak oleh kasir.
                    </p>
                    <p class="text-xs leading-relaxed text-rose-900">
                        <span class="font-bold">Alasan ditolak:</span> {{ $rejectedPayment->verification_notes }}
                    </p>
                    @if (($paymentSummary['submittable_amount'] ?? 0) > 0 && ! $isCanceled)
                        <p class="text-xs text-rose-800">
                            Silakan unggah ulang foto bukti pembayaran yang jelas melalui formulir di bawah ini.
                        </p>
                    @endif
                </div>
            </div>
        @endif

        {{-- Form Unggah Bukti Pembayaran --}}
        @if (($paymentSummary['submittable_amount'] ?? 0) > 0 && ! $isCanceled)
            <div
                class="space-y-4 rounded-2xl border border-brand-200 bg-brand-50/40 p-5 sm:p-6 print:hidden"
                x-data="{
                    openUpload: {{ $errors->has('phone_last_4') || $errors->has('amount') || $errors->has('proof_file') ? 'true' : 'false' }},
                    method: 'Transfer',
                    previewUrl: null,
                    isSubmitting: false,
                    handleFile(e) {
                        if (this.previewUrl) {
                            URL.revokeObjectURL(this.previewUrl);
                            this.previewUrl = null;
                        }
                        const f = e.target.files?.[0];
                        if (f && f.type.startsWith('image/')) {
                            this.previewUrl = URL.createObjectURL(f);
                        }
                    }
                }"
            >
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex size-6 items-center justify-center rounded-full bg-brand-600 text-xs text-white">
                                <x-lucide-upload class="size-3.5" aria-hidden="true" />
                            </span>
                            <h2 class="text-sm font-bold text-slate-900">Bayar Non-Tunai &amp; Kirim Bukti Transfer</h2>
                        </div>
                        <p class="max-w-lg text-xs leading-relaxed text-slate-600">
                            @auth
                                Sudah transfer m-banking atau scan QRIS? Unggah bukti pembayaran di sini untuk verifikasi kasir.
                            @else
                                Sudah transfer m-banking atau scan QRIS? Kirim bukti bayar langsung ke kasir tanpa perlu login atau registrasi akun.
                            @endauth
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="openUpload = ! openUpload"
                        :aria-expanded="openUpload.toString()"
                        aria-controls="lookup-payment-proof-panel"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center gap-1.5 rounded-xl bg-brand-600 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                    >
                        <x-lucide-credit-card class="size-4" aria-hidden="true" />
                        <span x-text="openUpload ? 'Tutup Formulir' : 'Kirim Bukti Pembayaran'">Kirim Bukti Pembayaran</span>
                        <span class="inline-flex transition-transform duration-200" :class="openUpload ? 'rotate-180' : ''" aria-hidden="true">
                            <x-lucide-chevron-down class="size-3.5" />
                        </span>
                    </button>
                </div>

                {{-- Formulir Input Bukti Bayar --}}
                <div id="lookup-payment-proof-panel" x-show="openUpload" x-cloak class="border-t border-brand-100/80 pt-3">
                    <form
                        method="POST"
                        action="{{ route('transactions.lookup.payment-proof') }}"
                        enctype="multipart/form-data"
                        class="space-y-4"
                        @submit="isSubmitting = true"
                    >
                        @csrf
                        <input type="hidden" name="transaction_code" value="{{ $transaction->transaction_code }}">

                        {{-- Kotak Info Rekening Tujuan --}}
                        <div class="space-y-2 rounded-xl border border-slate-200/90 bg-white p-3.5 text-xs">
                            <p class="flex items-center gap-1.5 font-bold text-slate-800">
                                <x-lucide-info class="size-3.5 text-brand-600" aria-hidden="true" />
                                <span>Rekening &amp; Pembayaran Resmi Outlet:</span>
                            </p>
                            <div class="grid grid-cols-1 gap-2 pt-1 text-slate-600 sm:grid-cols-2">
                                <div class="rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                    <span class="block text-xs font-semibold text-slate-500">BCA Outlet CUCI.IN</span>
                                    <span class="font-mono text-sm font-bold text-slate-900">822 0192 881</span>
                                    <span class="block text-xs text-slate-500">a.n CUCI IN LAUNDRY</span>
                                </div>
                                <div class="rounded-lg border border-slate-100 bg-slate-50 p-2.5">
                                    <span class="block text-xs font-semibold text-slate-500">QRIS Outlet</span>
                                    <span class="text-sm font-bold text-slate-900">Semua E-Wallet / Mobile Banking</span>
                                    <span class="block text-xs text-slate-500">Scan QR pada struk fisik atau hubungi kasir</span>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            {{-- Pilihan Metode --}}
                            <div>
                                <label for="guest-payment-method" class="mb-1 block text-xs font-bold text-slate-700">
                                    Metode Pembayaran <span class="text-rose-600" aria-hidden="true">*</span>
                                </label>
                                <select
                                    id="guest-payment-method"
                                    name="method"
                                    x-model="method"
                                    required
                                    @error('method') aria-invalid="true" aria-describedby="guest-payment-method-error" @enderror
                                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-base font-semibold text-slate-800 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                >
                                    <option value="Transfer">Transfer Bank (BCA/Mandiri/BRI/SeaBank)</option>
                                    <option value="QRIS">QRIS (Gopay/OVO/ShopeePay/Dana)</option>
                                </select>
                                @error('method')
                                    <p id="guest-payment-method-error" role="alert" class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Nominal Pembayaran --}}
                            <div>
                                <label for="guest-payment-amount" class="mb-1 block text-xs font-bold text-slate-700">
                                    Nominal Pembayaran (Rp) <span class="text-rose-600" aria-hidden="true">*</span>
                                </label>
                                <input
                                    type="number"
                                    id="guest-payment-amount"
                                    name="amount"
                                    value="{{ old('amount', $paymentSummary['submittable_amount']) }}"
                                    max="{{ $paymentSummary['submittable_amount'] }}"
                                    min="100"
                                    inputmode="numeric"
                                    required
                                    @error('amount') aria-invalid="true" aria-describedby="guest-payment-amount-error" @enderror
                                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 font-mono text-base font-bold tabular-nums text-slate-900 placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                    placeholder="Contoh: {{ $paymentSummary['submittable_amount'] }}"
                                />
                                @error('amount')
                                    <p id="guest-payment-amount-error" role="alert" class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- 4 Digit Terakhir No HP (Verifikasi Keamanan Pelanggan) --}}
                        <div>
                            <label for="guest-phone-last-4" class="mb-1 block text-xs font-bold text-slate-700">
                                Verifikasi 4 Digit Terakhir No. WhatsApp / HP Terdaftar <span class="text-rose-600" aria-hidden="true">*</span>
                            </label>
                            <div class="relative max-w-xs">
                                <input
                                    type="text"
                                    id="guest-phone-last-4"
                                    name="phone_last_4"
                                    value="{{ old('phone_last_4', $phoneLast4 ?? '') }}"
                                    maxlength="4"
                                    pattern="\d{4}"
                                    inputmode="numeric"
                                    autocomplete="off"
                                    required
                                    aria-describedby="guest-phone-last-4-help @error('phone_last_4') guest-phone-last-4-error @enderror"
                                    @error('phone_last_4') aria-invalid="true" @enderror
                                    placeholder="Contoh: 7890"
                                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-white px-3 font-mono text-base font-bold tracking-widest text-slate-900 placeholder:font-sans placeholder:font-normal placeholder:tracking-normal placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                />
                            </div>
                            <p id="guest-phone-last-4-help" class="mt-1 text-xs text-slate-500">
                                Masukkan 4 angka terakhir nomor telepon yang Anda berikan ke kasir saat menitipkan cucian.
                            </p>
                            @error('phone_last_4')
                                <p id="guest-phone-last-4-error" role="alert" class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Upload Berkas Bukti Foto --}}
                        <div>
                            <label for="guest-proof-file" class="mb-1 block text-xs font-bold text-slate-700">
                                Lampirkan Foto Bukti Transfer / Struk QRIS <span class="text-rose-600" aria-hidden="true">*</span>
                            </label>
                            <input
                                type="file"
                                id="guest-proof-file"
                                name="proof_file"
                                accept="image/png,image/jpeg,image/webp"
                                required
                                aria-describedby="guest-proof-file-help @error('proof_file') guest-proof-file-error @enderror"
                                @error('proof_file') aria-invalid="true" @enderror
                                @change="handleFile($event)"
                                class="block w-full rounded-xl border border-slate-200 bg-white p-1.5 text-xs text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 file:mr-3 file:min-h-9 pointer-coarse:file:min-h-11 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 cursor-pointer"
                            />
                            <p id="guest-proof-file-help" class="mt-1 text-xs text-slate-500">Format JPG, PNG, atau WEBP (Maksimal 5 MB).</p>
                            @error('proof_file')
                                <p id="guest-proof-file-error" role="alert" class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror

                            {{-- Live Thumbnail Preview --}}
                            <template x-if="previewUrl">
                                <div class="mt-2.5 max-w-xs rounded-xl border border-slate-200 bg-white p-2">
                                    <img :src="previewUrl" alt="Pratinjau Bukti Transfer" class="max-h-48 w-full rounded-lg object-contain" />
                                </div>
                            </template>
                        </div>

                        {{-- Tombol Submit --}}
                        <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                            <button
                                type="button"
                                @click="openUpload = false"
                                class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="isSubmitting"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-brand-600 px-5 py-2 text-xs font-bold text-white transition hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-60 cursor-pointer"
                            >
                                <svg x-show="isSubmitting" x-cloak class="size-3.5 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <x-lucide-send x-show="!isSubmitting" class="size-3.5" aria-hidden="true" />
                                <span x-text="isSubmitting ? 'Mengirim...' : 'Kirim Bukti Pembayaran'">Kirim Bukti Pembayaran</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- Aksi Bantuan Kasir & Pengaduan Kendala Cucian --}}
        <div class="flex flex-col items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 sm:flex-row print:hidden">
            <div class="space-y-1 text-center sm:text-left">
                <p class="text-xs font-bold text-slate-900 sm:text-sm">Ada kendala atau pertanyaan seputar pakaianmu?</p>
                <p class="text-xs text-slate-500">Pakaian ada noda khusus, butuh konfirmasi kilat, atau ingin menghubungi outlet? Beri tahu tim kami langsung.</p>
            </div>

            <div class="flex w-full shrink-0 flex-wrap items-center justify-center gap-2.5 sm:w-auto">
                @if ($canCustomerSubmitComplaint)
                    <x-ui.button
                        :href="route('customer.complaints.create', ['transaction_code' => $transaction->transaction_code])"
                        variant="soft-warning"
                        size="md"
                    >
                        <x-lucide-alert-triangle class="size-4 text-amber-600" aria-hidden="true" />
                        <span>Ajukan Pengaduan</span>
                    </x-ui.button>
                @elseif ($canViewExistingComplaint)
                    <x-ui.button
                        :href="route('customer.complaints.show', $existingComplaint)"
                        variant="soft"
                        size="md"
                    >
                        <x-lucide-alert-circle class="size-4 text-brand-700" aria-hidden="true" />
                        <span>Lihat Pengaduan</span>
                    </x-ui.button>
                @elseif ($needsProfileCompletion)
                    <x-ui.button
                        :href="route('auth.google.complete-profile')"
                        variant="soft-warning"
                        size="md"
                    >
                        <x-lucide-user class="size-4 text-amber-600" aria-hidden="true" />
                        <span>Lengkapi Profil untuk Pengaduan</span>
                    </x-ui.button>
                @elseif ($shouldPromptLoginForComplaint)
                    <x-ui.button
                        :href="route('login')"
                        variant="soft-warning"
                        size="md"
                    >
                        <x-lucide-log-in class="size-4 text-amber-600" aria-hidden="true" />
                        <span>Masuk untuk Ajukan Pengaduan</span>
                    </x-ui.button>
                @endif

                @php
                    $outletWhatsapp = preg_replace('/[^0-9]/', '', (string) config('app.outlet_whatsapp', ''));
                    if (str_starts_with($outletWhatsapp, '620')) {
                        $outletWhatsapp = '62'.substr($outletWhatsapp, 3);
                    } elseif (str_starts_with($outletWhatsapp, '0')) {
                        $outletWhatsapp = '62'.substr($outletWhatsapp, 1);
                    } elseif ($outletWhatsapp !== '' && str_starts_with($outletWhatsapp, '8')) {
                        $outletWhatsapp = '62'.$outletWhatsapp;
                    }
                    $waBaseUrl = preg_match('/^[1-9][0-9]{8,14}$/', $outletWhatsapp) ? 'https://wa.me/'.$outletWhatsapp : null;
                    $waMessage = rawurlencode('Halo Kasir CUCI.IN, saya ingin menanyakan status cucian untuk nomor nota: '.$transaction->transaction_code);
                @endphp

                @if ($waBaseUrl)
                <x-ui.button
                    :href="$waBaseUrl.'?text='.$waMessage"
                    target="_blank"
                    rel="noopener noreferrer"
                    variant="secondary"
                    size="md"
                >
                    <x-lucide-message-circle class="size-4 text-emerald-600" aria-hidden="true" />
                    <span>Tanya Kasir</span>
                </x-ui.button>
                @endif
            </div>
        </div>

        {{-- Navigasi Kembali --}}
        <div class="flex items-center justify-center pt-1 text-xs text-slate-500 print:hidden">
            <x-ui.button
                :href="route('transactions.lookup')"
                variant="ghost"
                size="md"
            >
                <x-lucide-arrow-left class="size-4" aria-hidden="true" />
                <span>Cek Nomor Nota Lainnya</span>
            </x-ui.button>
        </div>
    </div>
@endif

{{-- Script Utilitas: Salin Tautan, Riwayat Pencarian Lokal, & QR Scanner --}}
<script>
    function copyTrackingLink() {
        const btn = document.getElementById('btn-copy-link');
        if (!btn) return;
        const url = btn.getAttribute('data-url') || window.location.href;
        const iconCopy = document.getElementById('icon-copy');
        const iconCopied = document.getElementById('icon-copied');
        const textCopy = document.getElementById('text-copy');
        const statusEl = document.getElementById('copy-link-status');

        const onCopied = () => {
            if (iconCopy) iconCopy.classList.add('hidden');
            if (iconCopied) iconCopied.classList.remove('hidden');
            if (textCopy) textCopy.textContent = 'Tersalin!';
            if (statusEl) statusEl.textContent = 'Tautan pelacakan disalin ke papan klip.';
            setTimeout(() => {
                if (iconCopy) iconCopy.classList.remove('hidden');
                if (iconCopied) iconCopied.classList.add('hidden');
                if (textCopy) textCopy.textContent = 'Salin Tautan';
                if (statusEl) statusEl.textContent = '';
            }, 2200);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(url).then(onCopied).catch(() => fallbackCopy(url, onCopied));
        } else {
            fallbackCopy(url, onCopied);
        }
    }

    function fallbackCopy(text, callback) {
        const temp = document.createElement('textarea');
        temp.value = text;
        temp.style.position = 'fixed';
        temp.style.opacity = '0';
        document.body.appendChild(temp);
        temp.focus();
        temp.select();
        try {
            document.execCommand('copy');
            if (callback) callback();
        } catch (e) {
            console.warn('Gagal menyalin tautan:', e);
        }
        document.body.removeChild(temp);
    }

    const RECENT_KEY = 'cuciin_recent_lookups';
    const LOOKUP_BASE_URL = @js(route('transactions.lookup'));
    const IS_STAFF_OR_ADMIN = @js($isStaffOrAdmin);

    function getRecentSearches() {
        try {
            const data = localStorage.getItem(RECENT_KEY);
            const parsed = data ? JSON.parse(data) : [];
            if (!Array.isArray(parsed)) return [];
            return parsed
                .map(item => {
                    if (typeof item === 'string') {
                        const cleaned = item.trim().toUpperCase();
                        return cleaned ? { code: cleaned, token: '' } : null;
                    }
                    if (item && typeof item === 'object' && typeof item.code === 'string') {
                        const cleaned = item.code.trim().toUpperCase();
                        const token = typeof item.token === 'string' ? item.token.trim() : '';
                        return cleaned ? { code: cleaned, token } : null;
                    }
                    return null;
                })
                .filter(Boolean);
        } catch (e) {
            return [];
        }
    }

    function saveRecentSearch(code, token = '') {
        if (!code || typeof code !== 'string') return;
        code = code.trim().toUpperCase();
        token = typeof token === 'string' ? token.trim() : '';
        if (!code) return;
        try {
            let recents = getRecentSearches();
            recents = recents.filter(item => item.code !== code);
            recents.unshift({ code, token });
            if (recents.length > 4) recents = recents.slice(0, 4);
            localStorage.setItem(RECENT_KEY, JSON.stringify(recents));
        } catch (e) {}
    }

    function clearRecentSearches() {
        try {
            localStorage.removeItem(RECENT_KEY);
            const container = document.getElementById('recent-searches-box');
            if (container) container.classList.add('hidden');
        } catch (e) {}
    }

    function selectRecentEntry(entry) {
        if (entry && entry.token) {
            window.location.href = LOOKUP_BASE_URL + '?t=' + encodeURIComponent(entry.token);
            return;
        }
        const input = document.getElementById('code');
        const phoneInput = document.getElementById('lookup-phone-last-4');
        if (input && entry && entry.code) {
            input.value = entry.code;
            if (IS_STAFF_OR_ADMIN || (phoneInput && /^\d{4}$/.test(phoneInput.value.trim()))) {
                input.form?.submit();
            } else if (phoneInput) {
                phoneInput.focus();
            } else {
                input.form?.submit();
            }
        }
    }

    function renderRecentSearches() {
        const container = document.getElementById('recent-searches-box');
        const chips = document.getElementById('recent-searches-chips');
        if (!container || !chips) return;

        const recents = getRecentSearches();
        if (recents.length === 0) {
            container.classList.add('hidden');
            return;
        }

        chips.innerHTML = '';
        recents.forEach(entry => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'inline-flex min-h-8 pointer-coarse:min-h-11 items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-xs font-mono font-medium text-slate-700 hover:border-brand-500 hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 transition cursor-pointer';
            const dot = document.createElement('span');
            dot.className = 'size-1.5 rounded-full bg-brand-500';
            dot.setAttribute('aria-hidden', 'true');
            const label = document.createElement('span');
            label.textContent = entry.code;
            btn.appendChild(dot);
            btn.appendChild(label);
            btn.onclick = () => selectRecentEntry(entry);
            chips.appendChild(btn);
        });

        container.classList.remove('hidden');
    }

    let html5QrScannerInstance = null;
    let cameraDevices = [];
    let currentCameraIndex = 0;

    function loadHtml5QrcodeScript() {
        return new Promise((resolve, reject) => {
            if (window.Html5Qrcode) {
                return resolve(window.Html5Qrcode);
            }
            const existing = document.getElementById('html5-qrcode-cdn-script');
            if (existing) {
                existing.addEventListener('load', () => resolve(window.Html5Qrcode));
                existing.addEventListener('error', () => reject(new Error('Gagal memuat modul scanner kamera.')));
                return;
            }
            const script = document.createElement('script');
            script.id = 'html5-qrcode-cdn-script';
            script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
            script.integrity = 'sha384-c9d8RFSL+u3exBOJ4Yp3HUJXS4znl9f+z66d1y54ig+ea249SpqR+w1wyvXz/lk+';
            script.crossOrigin = 'anonymous';
            script.async = true;
            script.onload = () => resolve(window.Html5Qrcode);
            script.onerror = () => reject(new Error('Gagal memuat pustaka scanner kamera.'));
            document.head.appendChild(script);
        });
    }

    function extractLookupTarget(rawText) {
        if (!rawText) return { token: '', code: '' };
        const raw = String(rawText).trim();

        try {
            if (raw.includes('t=') || raw.includes('code=')) {
                const queryPart = raw.includes('?') ? raw.slice(raw.indexOf('?')) : ('?' + raw);
                const parsedUrl = new URL(queryPart, 'http://localhost');
                const queryToken = parsedUrl.searchParams.get('t');
                if (queryToken && /^[A-Za-z0-9]{16,32}$/.test(queryToken.trim())) {
                    return { token: queryToken.trim(), code: '' };
                }
                const queryCode = parsedUrl.searchParams.get('code');
                if (queryCode) {
                    return { token: '', code: queryCode.trim().toUpperCase() };
                }
            }
        } catch (e) {
            // URL parse fallback
        }

        const tokenMatch = raw.match(/(?:^|[?&])t=([A-Za-z0-9]{16,32})(?:&|#|$)/);
        if (tokenMatch && tokenMatch[1]) {
            return { token: tokenMatch[1].trim(), code: '' };
        }

        const codeMatch = raw.match(/(?:^|[?&])code=([^&#]+)/i);
        if (codeMatch && codeMatch[1]) {
            return { token: '', code: decodeURIComponent(codeMatch[1]).trim().toUpperCase() };
        }

        if (/^[A-Za-z0-9]{16,32}$/.test(raw) && !raw.includes('-')) {
            return { token: raw, code: '' };
        }

        return { token: '', code: raw.toUpperCase() };
    }

    async function stopQrScanner() {
        if (html5QrScannerInstance) {
            try {
                if (html5QrScannerInstance.isScanning) {
                    await html5QrScannerInstance.stop();
                }
            } catch (e) {
                console.warn('Gagal menghentikan scanner kamera:', e);
            }
        }
    }

    async function openQrScannerModal() {
        const modal = document.getElementById('qr-scanner-modal');
        const loading = document.getElementById('qr-scanner-loading');
        const errorBox = document.getElementById('qr-scanner-error');
        const errorText = document.getElementById('qr-scanner-error-text');
        const switchBtn = document.getElementById('btn-switch-camera');

        if (!modal) return;
        if (!modal.open) {
            modal.showModal();
        }
        if (loading) loading.classList.remove('hidden');
        if (errorBox) errorBox.classList.add('hidden');

        try {
            if (!window.isSecureContext || !navigator.mediaDevices) {
                throw new Error('SECURE_CONTEXT_REQUIRED');
            }

            await loadHtml5QrcodeScript();

            if (!html5QrScannerInstance) {
                html5QrScannerInstance = new Html5Qrcode('qr-scanner-view', {
                    useBarCodeDetectorIfSupported: true,
                });
            }

            cameraDevices = await Html5Qrcode.getCameras();
            if (!cameraDevices || cameraDevices.length === 0) {
                throw new Error('Tidak ada perangkat kamera yang terdeteksi.');
            }

            if (switchBtn) {
                if (cameraDevices.length > 1) {
                    switchBtn.classList.remove('hidden');
                } else {
                    switchBtn.classList.add('hidden');
                }
            }

            const rearIndex = cameraDevices.findIndex(c => /back|rear|environment/i.test(c.label));
            currentCameraIndex = rearIndex !== -1 ? rearIndex : 0;

            if (!modal.open) return;
            const initialTarget = (rearIndex === -1 && cameraDevices.length > 1)
                ? { facingMode: 'environment' }
                : null;
            await startScanningWithCurrentCamera(initialTarget);
        } catch (err) {
            if (loading) loading.classList.add('hidden');
            if (errorBox) {
                errorBox.classList.remove('hidden');
                let message = 'Tidak dapat mengakses kamera. Pastikan izin kamera telah diberikan di browser.';
                const errStr = (err && (err.message || err.name || String(err))) || '';
                if (errStr === 'SECURE_CONTEXT_REQUIRED') {
                    message = 'Kamera hanya dapat diakses melalui HTTPS atau localhost. Silakan buka lewat HTTPS atau masukkan kode nota secara manual.';
                } else if (/notfound|device/i.test(errStr)) {
                    message = 'Tidak ada perangkat kamera yang terdeteksi di perangkat Anda. Gunakan input kode manual.';
                } else if (/denied|permission|notallowed/i.test(errStr)) {
                    message = 'Izin akses kamera ditolak oleh browser. Silakan izinkan akses kamera pada pengaturan browser.';
                }
                if (errorText) errorText.textContent = message;
            }
        }
    }

    async function startScanningWithCurrentCamera(explicitTarget = null) {
        const modal = document.getElementById('qr-scanner-modal');
        if (!modal || !modal.open) return;

        const loading = document.getElementById('qr-scanner-loading');
        if (!html5QrScannerInstance || cameraDevices.length === 0) return;

        const scannerConfig = {
            fps: 10,
            qrbox: (viewfinderWidth, viewfinderHeight) => {
                const edge = Math.max(150, Math.floor(Math.min(viewfinderWidth, viewfinderHeight) * 0.72));
                return { width: edge, height: edge };
            },
            aspectRatio: 1.0,
            useBarCodeDetectorIfSupported: true,
        };

        try {
            if (html5QrScannerInstance.isScanning) {
                await html5QrScannerInstance.stop();
            }

            const target = explicitTarget || cameraDevices[currentCameraIndex].id;
            try {
                await html5QrScannerInstance.start(target, scannerConfig, onQrScanSuccess, () => {});
            } catch (primaryErr) {
                if (explicitTarget) {
                    await html5QrScannerInstance.start(
                        cameraDevices[currentCameraIndex].id,
                        scannerConfig,
                        onQrScanSuccess,
                        () => {}
                    );
                } else {
                    throw primaryErr;
                }
            }

            if (loading) loading.classList.add('hidden');
        } catch (e) {
            if (loading) loading.classList.add('hidden');
            const errorBox = document.getElementById('qr-scanner-error');
            const errorText = document.getElementById('qr-scanner-error-text');
            if (errorBox) {
                errorBox.classList.remove('hidden');
                if (errorText) errorText.textContent = 'Gagal memulai video kamera: ' + (e.message || e);
            }
        }
    }

    async function switchCamera() {
        if (cameraDevices.length <= 1) return;
        currentCameraIndex = (currentCameraIndex + 1) % cameraDevices.length;
        const loading = document.getElementById('qr-scanner-loading');
        if (loading) loading.classList.remove('hidden');
        await startScanningWithCurrentCamera();
    }

    async function onQrScanSuccess(decodedText) {
        if (!decodedText) return;

        if (navigator.vibrate) {
            try { navigator.vibrate(80); } catch (e) {}
        }

        const target = extractLookupTarget(decodedText);

        await closeQrScannerModal();

        if (target.token) {
            window.location.href = LOOKUP_BASE_URL + '?t=' + encodeURIComponent(target.token);
            return;
        }

        const input = document.getElementById('code');
        const phoneInput = document.getElementById('lookup-phone-last-4');
        if (input && target.code) {
            input.value = target.code;
            if (IS_STAFF_OR_ADMIN || (phoneInput && /^\d{4}$/.test(phoneInput.value.trim()))) {
                input.form?.submit();
            } else if (phoneInput) {
                phoneInput.focus();
            } else {
                input.form?.submit();
            }
        }
    }

    async function closeQrScannerModal() {
        const modal = document.getElementById('qr-scanner-modal');
        if (modal && modal.open) {
            modal.close();
        }
        await stopQrScanner();
    }

    window.addEventListener('beforeunload', () => {
        stopQrScanner();
    });

    document.addEventListener('DOMContentLoaded', () => {
        renderRecentSearches();
        @if ($transaction)
            saveRecentSearch(@js($transaction->transaction_code), @js($transaction->public_token));
            renderRecentSearches();
        @endif

        const qrModalEl = document.getElementById('qr-scanner-modal');
        if (qrModalEl) {
            qrModalEl.addEventListener('close', () => {
                stopQrScanner();
            });

            if (!('closedBy' in HTMLDialogElement.prototype)) {
                const isOutsideDialog = (event, dialog) => {
                    const rect = dialog.getBoundingClientRect();
                    return event.clientX < rect.left
                        || event.clientX > rect.right
                        || event.clientY < rect.top
                        || event.clientY > rect.bottom;
                };
                let pressedOutsideDialog = false;
                qrModalEl.addEventListener('pointerdown', (event) => {
                    pressedOutsideDialog = isOutsideDialog(event, qrModalEl);
                });
                qrModalEl.addEventListener('pointerup', (event) => {
                    if (pressedOutsideDialog && isOutsideDialog(event, qrModalEl)) {
                        closeQrScannerModal();
                    }
                    pressedOutsideDialog = false;
                });
            }
        }
    });
</script>
