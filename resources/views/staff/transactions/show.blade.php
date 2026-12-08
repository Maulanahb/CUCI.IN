@php
    $currentRoutePrefix = $routePrefix ?? (request()->routeIs('admin.*') ? 'admin' : 'staff');
    $statusValue = $transaction->status instanceof \App\Enums\TransactionStatus ? $transaction->status->value : (string) $transaction->status;
    $paymentStatus = $transaction->payment_status;
    $isCancelled = $statusValue === 'Dibatalkan';
    $isPaidOff = $transaction->isPaidOff();
    $isPickedUp = $statusValue === 'Diambil';
    $remainingAmount = (float) $transaction->remaining_amount;
    $totalWeight = (float) $transaction->details->sum('weight');
    $itemCount = $transaction->details->count();
    $waShareUrl = $transaction->whatsapp_share_url;
@endphp

<x-layouts::app title="Detail Transaksi">

    <div
        class="space-y-7"
        x-data="{
            showPaymentModal: {{ $errors->has('amount') || $errors->has('method') || $errors->has('cash_received') || $errors->has('proof_file') ? 'true' : 'false' }},
            showPickupConfirm: false,
            submitting: false,
            method: @js(old('method', 'Tunai')),
            paymentAmount: @js(old('amount', $remainingAmount)),
            cashReceived: @js(old('cash_received', $remainingAmount)),
            remaining: {{ $remainingAmount }},
            isConfirmed: @js(old('is_confirmed', true)),
            hasProofFile: false,
            proofPreviewUrl: null,
            triggerEl: null,
            handleProofFile(event) {
                const file = event.target.files?.[0];
                if (this.proofPreviewUrl) {
                    URL.revokeObjectURL(this.proofPreviewUrl);
                    this.proofPreviewUrl = null;
                }
                this.hasProofFile = Boolean(file);
                if (file && file.type.startsWith('image/')) {
                    this.proofPreviewUrl = URL.createObjectURL(file);
                }
            },
            clearProofFile() {
                if (this.proofPreviewUrl) {
                    URL.revokeObjectURL(this.proofPreviewUrl);
                }
                this.proofPreviewUrl = null;
                this.hasProofFile = false;
                const input = document.getElementById('payment-proof-file');
                if (input) input.value = '';
            },
            formatRupiah(value) {
                return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(value) || 0);
            },
            get shortfall() {
                return Math.max(0, (Number(this.paymentAmount) || 0) - (Number(this.cashReceived) || 0));
            },
            get change() {
                return Math.max(0, (Number(this.cashReceived) || 0) - (Number(this.paymentAmount) || 0));
            },
            get hasChange() {
                return this.method === 'Tunai' && this.change > 0;
            },
            get isExactCash() {
                return this.method === 'Tunai' && Number(this.cashReceived) > 0 && Number(this.cashReceived) === Number(this.paymentAmount);
            },
            openPayment(event) {
                this.triggerEl = event?.currentTarget ?? null;
                this.showPaymentModal = true;
                setTimeout(() => this.$refs.paymentAmount?.focus(), 80);
            },
            closePayment() {
                if (this.submitting) {
                    return;
                }
                this.showPaymentModal = false;
                setTimeout(() => this.triggerEl?.focus(), 50);
            },
            syncCashToAmount(event) {
                this.paymentAmount = event.target.value;
                this.cashReceived = event.target.value;
            },
            trapFocus(event) {
                if (! this.showPaymentModal) {
                    return;
                }
                const panel = this.$refs.paymentPanel;
                if (! panel) {
                    return;
                }
                const focusable = panel.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])');
                if (focusable.length === 0) {
                    return;
                }
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (! event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            },
            submitPayment() {
                const proofInput = document.getElementById('payment-proof-file');

                if (
                    this.submitting ||
                    (this.method === 'Tunai' && this.shortfall > 0) ||
                    (this.method !== 'Tunai' && ! this.hasProofFile && (!proofInput || !proofInput.files?.length)) ||
                    !this.paymentAmount ||
                    this.paymentAmount > this.remaining
                ) {
                    return;
                }

                const form = document.getElementById('payment-form');

                if (form && typeof form.reportValidity === 'function' && !form.reportValidity()) {
                    return;
                }

                this.submitting = true;
                form?.submit();
            }
        }"
        @keydown.escape.window="closePayment()"
        @keydown.window="if (! $event.isComposing && ($event.ctrlKey || $event.metaKey) && $event.key === 'Enter' && showPaymentModal) { $event.preventDefault(); $event.stopPropagation(); submitPayment(); }"
        @keydown.tab="trapFocus($event)"
    >

        <div>
            <nav aria-label="Breadcrumb" class="mb-2 text-xs font-medium text-slate-500">
                <ol class="flex flex-wrap items-center gap-1.5">
                    <li><span class="font-semibold text-brand-700">CUCI.IN</span></li>
                    <li aria-hidden="true">/</li>
                    <li>
                        <a
                            href="{{ route($currentRoutePrefix . '.transactions.index') }}"
                            class="rounded transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            Transaksi
                        </a>
                    </li>
                    <li aria-hidden="true">/</li>
                    <li>
                        <span class="font-mono font-semibold text-slate-700" aria-current="page">{{ $transaction->transaction_code }}</span>
                    </li>
                </ol>
            </nav>

            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Detail Transaksi</h1>
            <p class="mt-1.5 text-sm text-slate-600">Rincian layanan, pembayaran, dan perjalanan cucian dalam satu nota.</p>
        </div>

        {{-- Identitas nota & aksi utama --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.status-badge :status="$transaction->status" />
                        <x-ui.payment-badge :status="$paymentStatus" size="sm" />

                        <span class="text-sm font-medium text-slate-500">
                            Dibuat {{ $transaction->created_at?->diffForHumans() ?? '-' }}
                        </span>
                    </div>

                    <div
                        class="mt-2.5 flex items-start gap-3"
                        x-data="{
                            copied: false,
                            copyCode() {
                                const code = @js($transaction->transaction_code);
                                if (! navigator.clipboard) {
                                    return;
                                }
                                navigator.clipboard.writeText(code).then(() => {
                                    this.copied = true;
                                    setTimeout(() => this.copied = false, 2000);
                                }).catch(() => {});
                            }
                        }"
                    >
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-brand-200/70 bg-brand-50 text-brand-700">
                            <x-lucide-receipt class="size-5" aria-hidden="true" />
                        </div>

                        <div class="min-w-0">
                            <p class="text-sm font-bold text-slate-500">Nota Kasir</p>
                            <p class="break-all font-mono text-xl font-bold tracking-tight text-slate-900 tabular-nums sm:text-2xl">
                                {{ $transaction->transaction_code }}
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="copyCode()"
                            class="inline-flex size-9 pointer-coarse:size-11 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:border-brand-300 hover:bg-slate-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                            :aria-label="copied ? 'Kode nota tersalin' : 'Salin kode nota'"
                            title="Salin kode nota"
                        >
                            <x-lucide-copy x-show="! copied" class="size-4" aria-hidden="true" />
                            <x-lucide-check x-show="copied" x-cloak class="size-4 text-emerald-600" aria-hidden="true" />
                        </button>
                        <span class="sr-only" role="status" aria-live="polite" x-text="copied ? 'Kode nota disalin ke papan klip.' : ''"></span>
                    </div>

                    <p class="mt-1.5 break-words text-sm font-semibold text-slate-700">
                        {{ $transaction->customer?->name ?? 'Pelanggan umum' }}

                        @if ($transaction->customer?->phone)
                            <span class="mx-1 text-slate-500" aria-hidden="true">&middot;</span>
                            <a href="tel:{{ $transaction->customer->phone }}" class="font-bold tabular-nums text-brand-700 hover:underline">
                                {{ $transaction->customer->phone }}
                            </a>
                        @endif
                    </p>

                    <div class="mt-3.5 flex flex-wrap items-center gap-x-5 gap-y-1.5 border-t border-slate-100 pt-3 text-sm text-slate-600">
                        <p class="flex items-center gap-1.5">
                            <x-lucide-clock class="size-3.5 text-slate-500" aria-hidden="true" />
                            <span class="text-slate-500">Estimasi selesai:</span>
                            <span class="font-semibold text-slate-800 tabular-nums">{{ $transaction->estimated_completed_at ? $transaction->estimated_completed_at->timezone(config('app.timezone'))->format('d M Y, H:i').' WIB' : '-' }}</span>
                        </p>

                        @if ($transaction->customer?->email)
                            <p class="flex items-center gap-1.5 min-w-0">
                                <x-lucide-mail class="size-3.5 text-slate-500" aria-hidden="true" />
                                <span class="text-slate-500">Email:</span>
                                <a href="mailto:{{ $transaction->customer->email }}" class="break-all font-medium text-brand-700 hover:underline">
                                    {{ $transaction->customer->email }}
                                </a>
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-end lg:flex-col lg:items-end">
                    <div class="sm:text-right">
                        <p class="text-sm font-bold text-slate-500">
                            {{ $isCancelled || $isPaidOff ? 'Status Pembayaran' : 'Sisa Tagihan' }}
                        </p>

                        @if ($isCancelled)
                            @if ($paymentStatus === 'Perlu Refund')
                                <p class="text-lg font-bold text-amber-800">
                                    Perlu Refund (<x-ui.money :value="$transaction->total_paid" />)
                                </p>
                            @else
                                <p class="text-lg font-bold text-slate-600">Transaksi dibatalkan</p>
                            @endif
                        @elseif ($isPaidOff)
                            <p class="text-2xl font-bold text-emerald-700 tracking-tight sm:text-3xl">Lunas</p>
                        @else
                            <p class="text-2xl font-bold text-rose-700 tabular-nums tracking-tight sm:text-3xl">
                                <x-ui.money :value="$remainingAmount" />
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if (! $isCancelled && ! $isPickedUp)
                            @if ($isPaidOff && $statusValue === 'Selesai')
                                <x-ui.button
                                    type="button"
                                    variant="primary"
                                    size="sm"
                                    @click="showPickupConfirm = true"
                                    class="w-full sm:w-auto inline-flex items-center gap-1.5 cursor-pointer"
                                >
                                    <x-lucide-check-circle class="size-4" aria-hidden="true" />
                                    <span>Tandai Diambil</span>
                                </x-ui.button>
                            @elseif ($isPaidOff && in_array($statusValue, ['Diterima', 'Diproses'], true))
                                @php
                                    $headerNextStatus = $statusValue === 'Diterima' ? 'Diproses' : 'Selesai';
                                    $headerNextLabel = $statusValue === 'Diterima' ? 'Mulai Cuci' : 'Tandai Selesai';
                                @endphp
                                <form
                                    method="POST"
                                    action="{{ route("{$currentRoutePrefix}.transactions.status", $transaction) }}"
                                    class="w-full sm:w-auto"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $headerNextStatus }}">
                                    <x-ui.button type="submit" variant="primary" size="sm" class="w-full sm:w-auto inline-flex items-center gap-1.5 cursor-pointer">
                                        <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                                        <span>{{ $headerNextLabel }}</span>
                                    </x-ui.button>
                                </form>
                            @elseif (! $isPaidOff)
                                <x-ui.button
                                    type="button"
                                    variant="primary"
                                    size="sm"
                                    x-ref="paymentTrigger"
                                    @click="openPayment($event)"
                                    class="w-full sm:w-auto inline-flex items-center gap-1.5 cursor-pointer"
                                >
                                    <x-lucide-credit-card class="size-4" aria-hidden="true" />
                                    <span>Catat Pembayaran</span>
                                </x-ui.button>
                            @endif
                        @endif

                        @if ($waShareUrl)
                            <x-ui.button
                                id="btn-share-whatsapp"
                                :href="$waShareUrl"
                                variant="secondary"
                                size="sm"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 hover:border-emerald-400 cursor-pointer"
                                title="Kirim bukti nota dan link tracking ke WhatsApp pelanggan"
                            >
                                <x-lucide-message-circle class="size-4 text-emerald-600" aria-hidden="true" />
                                <span>Kirim WhatsApp</span>
                            </x-ui.button>
                        @endif

                        <x-ui.button
                            id="btn-print-receipt"
                            :href="route($currentRoutePrefix . '.transactions.print', $transaction)"
                            variant="{{ ($isCancelled || $isPickedUp) ? 'primary' : 'secondary' }}"
                            size="sm"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 cursor-pointer"
                        >
                            <x-lucide-printer class="size-4 {{ ($isCancelled || $isPickedUp) ? 'text-white' : 'text-slate-500' }}" aria-hidden="true" />
                            <span>Cetak Nota</span>
                            <span class="rounded px-1.5 py-0.5 font-mono text-xs font-bold {{ ($isCancelled || $isPickedUp) ? 'bg-white/20 text-white' : 'bg-slate-200/80 text-slate-700' }}">Thermal</span>
                        </x-ui.button>

                        <x-ui.button
                            :href="route($currentRoutePrefix . '.transactions.index')"
                            variant="secondary"
                            size="sm"
                            class="inline-flex items-center gap-1.5 cursor-pointer"
                        >
                            <x-lucide-arrow-left class="size-4 text-slate-500" aria-hidden="true" />
                            <span>Kembali</span>
                        </x-ui.button>
                    </div>
                </div>
            </div>

            @if (! $isCancelled && ! $isPickedUp && $isPaidOff && $statusValue === 'Selesai')
                <x-ui.modal
                    show="showPickupConfirm"
                    title="Konfirmasi penyerahan cucian"
                    description="Tandai cucian sudah diambil pelanggan? Status ini bersifat final dan tidak dapat diubah lagi."
                    maxWidth="md"
                >
                    <div class="space-y-4">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-sm text-slate-700">
                            <span class="font-mono font-bold text-slate-900">{{ $transaction->transaction_code }}</span>
                            <span class="mx-1 text-slate-500" aria-hidden="true">&middot;</span>
                            <span>{{ $transaction->customer?->name ?? 'Pelanggan umum' }}</span>
                        </div>

                        <form
                            method="POST"
                            action="{{ route("{$currentRoutePrefix}.transactions.status", $transaction) }}"
                            class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"
                        >
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="Diambil">
                            <x-ui.button
                                type="button"
                                variant="secondary"
                                @click="showPickupConfirm = false"
                                class="w-full sm:w-auto justify-center cursor-pointer"
                            >
                                Batal
                            </x-ui.button>
                            <x-ui.button
                                type="submit"
                                variant="primary"
                                class="w-full sm:w-auto justify-center cursor-pointer"
                            >
                                <x-lucide-check-circle class="size-4" aria-hidden="true" />
                                <span>Ya, Tandai Diambil</span>
                            </x-ui.button>
                        </form>
                    </div>
                </x-ui.modal>
            @endif
        </div>

        {{-- ============================================================
            FLASH PESAN SUKSES & ERROR GLOBAL
        ============================================================= --}}
        @if (session('success'))
            <x-ui.alert variant="success" dismissible>
                <div class="space-y-2">
                    <p class="font-medium text-slate-800">{{ session('success') }}</p>
                    @if (! $isCancelled)
                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <a
                                href="{{ route($currentRoutePrefix . '.transactions.print', $transaction) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                            >
                                <x-lucide-printer class="size-3.5 text-slate-600" aria-hidden="true" />
                                <span>Cetak Nota Thermal</span>
                            </a>
                            @if ($waShareUrl)
                                <a
                                    href="{{ $waShareUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1.5 rounded-lg border border-emerald-700 bg-emerald-700 px-2.5 py-1 text-xs font-bold text-white transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 cursor-pointer"
                                >
                                    <x-lucide-message-circle class="size-3.5 text-white" aria-hidden="true" />
                                    <span>Kirim Nota via WhatsApp</span>
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </x-ui.alert>
        @endif

        @if ($errors->any() && ! ($errors->has('amount') || $errors->has('method') || $errors->has('cash_received') || $errors->has('proof_file') || $errors->has('status') || $errors->has('notes')))
            <x-ui.alert variant="destructive" title="Terjadi kesalahan input:" dismissible>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-sm font-normal">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- ============================================================
            DETAIL LAYANAN
        ============================================================= --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="flex flex-col gap-2 border-b border-slate-100 bg-slate-50/50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-brand-200/70 bg-brand-50 text-brand-700">
                        <x-lucide-layers class="size-4" aria-hidden="true" />
                    </div>

                    <div>
                        <h2 id="service-details-heading" class="text-lg font-semibold tracking-tight text-slate-900">
                            Detail Layanan
                        </h2>

                        <p class="mt-0.5 text-sm text-slate-500">
                            Rincian paket layanan laundry dalam transaksi ini.
                        </p>
                    </div>
                </div>

                <x-ui.badge tone="neutral" size="sm" class="tabular-nums self-start sm:self-auto">
                    {{ $itemCount }} layanan &middot; {{ number_format($totalWeight, 2, ',', '.') }} kg
                </x-ui.badge>
            </div>

            {{-- Tabel (desktop) --}}
            <div
                tabindex="0"
                role="region"
                aria-labelledby="service-details-heading"
                class="hidden overflow-x-auto lg:block focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
            >
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Rincian layanan laundry pada nota {{ $transaction->transaction_code }}</caption>
                    <thead class="bg-slate-50/80 text-sm font-bold text-slate-500 border-b border-slate-100">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">Layanan</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Berat</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Harga / Unit</th>
                            <th scope="col" class="px-5 py-3 text-right font-semibold">Subtotal</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100">
                        @forelse ($transaction->details as $detail)
                            @php
                                $detailMinOrder = (float) ($detail->service?->minimum_order ?? 0);
                                $detailWeight = (float) $detail->weight;
                                $isMinOrderCharged = $detailMinOrder > 0
                                    && $detailWeight < $detailMinOrder
                                    && (float) $detail->subtotal > round($detailWeight * (float) $detail->unit_price, 2);
                                $detailUnit = $detail->service?->unit ?? 'kg';
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-900">
                                        {{ $detail->service?->name ?? 'Layanan' }}
                                    </p>
                                </td>

                                <td class="px-5 py-4 text-slate-600">
                                    <span class="tabular-nums font-mono font-medium">{{ number_format($detailWeight, 2, ',', '.') }} {{ $detailUnit }}</span>
                                    @if ($isMinOrderCharged)
                                        <p class="mt-0.5 text-xs font-medium text-amber-800">
                                            Tagihan min. {{ number_format($detailMinOrder, 2, ',', '.') }} {{ $detailUnit }}
                                        </p>
                                    @endif
                                </td>

                                <td class="px-5 py-4 text-slate-600">
                                    <x-ui.money :value="$detail->unit_price" class="tabular-nums" />
                                </td>

                                <td class="px-5 py-4 text-right font-bold text-slate-900 tabular-nums">
                                    <x-ui.money :value="$detail->subtotal" class="font-bold text-slate-900 tabular-nums" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center">
                                    <p class="text-sm font-medium text-slate-500">
                                        Belum ada detail layanan.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    @if ($transaction->details->isNotEmpty())
                        <tfoot class="border-t border-slate-200/90 bg-slate-50/80">
                            <tr>
                                <td colspan="3" class="px-5 py-3 text-sm font-bold text-slate-600 tabular-nums">
                                    Total {{ number_format($totalWeight, 2, ',', '.') }} kg
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <x-ui.money :value="$transaction->total_amount" class="text-sm font-bold text-slate-900 tabular-nums" />
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            {{-- Kartu (mobile & tablet) --}}
            <div class="divide-y divide-slate-100 lg:hidden">
                @forelse ($transaction->details as $detail)
                    @php
                        $detailMinOrder = (float) ($detail->service?->minimum_order ?? 0);
                        $detailWeight = (float) $detail->weight;
                        $isMinOrderCharged = $detailMinOrder > 0
                            && $detailWeight < $detailMinOrder
                            && (float) $detail->subtotal > round($detailWeight * (float) $detail->unit_price, 2);
                        $detailUnit = $detail->service?->unit ?? 'kg';
                    @endphp
                    <div class="flex items-start justify-between gap-3 px-5 py-4">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900">
                                {{ $detail->service?->name ?? 'Layanan' }}
                            </p>
                            <p class="mt-0.5 text-sm text-slate-500">
                                <span class="tabular-nums font-mono">{{ number_format($detailWeight, 2, ',', '.') }} {{ $detailUnit }}</span>
                                &times; <x-ui.money :value="$detail->unit_price" class="tabular-nums" />
                            </p>
                            @if ($isMinOrderCharged)
                                <p class="mt-0.5 text-xs font-medium text-amber-800">
                                    Tagihan min. {{ number_format($detailMinOrder, 2, ',', '.') }} {{ $detailUnit }}
                                </p>
                            @endif
                        </div>

                        <x-ui.money :value="$detail->subtotal" class="shrink-0 text-sm font-bold text-slate-900 tabular-nums" />
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">
                        Belum ada detail layanan.
                    </p>
                @endforelse

                @if ($transaction->details->isNotEmpty())
                    <div class="flex items-center justify-between bg-slate-50 px-5 py-3">
                        <span class="text-sm font-bold text-slate-700">Total</span>
                        <x-ui.money :value="$transaction->total_amount" class="text-sm font-bold text-slate-900 tabular-nums" />
                    </div>
                @endif
            </div>
        </div>

        {{-- ============================================================
            INFORMASI & RIWAYAT PEMBAYARAN (MVP-07)
        ============================================================= --}}
        <div id="pembayaran" class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-3">
                        <div class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-brand-200/70 bg-brand-50 text-brand-700">
                            <x-lucide-credit-card class="size-4" aria-hidden="true" />
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h2 class="text-lg font-semibold tracking-tight text-slate-900">
                                    Informasi & Riwayat Pembayaran
                                </h2>
                                <x-ui.payment-badge :status="$paymentStatus" size="sm" />
                            </div>
                            <p class="mt-0.5 text-sm text-slate-500">
                                Status pembayaran kasir, rincian pelunasan, dan riwayat transaksi keuangan.
                            </p>
                        </div>
                    </div>

                    @if (! $transaction->isPaidOff() && ! $isCancelled)
                        <x-ui.button
                            type="button"
                            variant="primary"
                            size="sm"
                            @click="openPayment($event)"
                            class="w-full sm:w-auto shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 cursor-pointer"
                        >
                            <x-lucide-plus class="size-4" aria-hidden="true" />
                            <span>Catat Pembayaran / Pelunasan</span>
                        </x-ui.button>
                    @endif
                </div>

                {{-- Ringkasan tagihan --}}
                <div class="mt-6 grid grid-cols-1 gap-3 {{ $remainingAmount > 0 ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }}">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <span class="text-sm font-bold text-slate-500">Total Tagihan</span>
                        <p class="mt-3 text-2xl font-semibold text-slate-900 tabular-nums">
                            <x-ui.money :value="$transaction->total_amount" />
                        </p>
                    </div>

                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4">
                        <span class="text-sm font-bold text-emerald-800">Sudah Dibayar</span>
                        <p class="mt-3 text-2xl font-semibold text-emerald-700 tabular-nums">
                            <x-ui.money :value="$transaction->total_paid" />
                        </p>
                    </div>

                    @if ($remainingAmount > 0)
                        <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-4">
                            <span class="text-sm font-bold text-rose-800">Sisa Tagihan</span>
                            <p class="mt-3 text-2xl font-semibold text-rose-700 tabular-nums">
                                <x-ui.money :value="$remainingAmount" />
                            </p>
                        </div>
                    @endif
                </div>

                {{-- Riwayat pembayaran --}}
                <div class="mt-6">
                    <h3 id="payment-history-heading" class="mb-3 text-sm font-bold text-slate-500">
                        Catatan Transaksi Pembayaran
                    </h3>

                    {{-- Tabel (desktop) --}}
                    <div
                        tabindex="0"
                        role="region"
                        aria-labelledby="payment-history-heading"
                        class="hidden overflow-x-auto rounded-xl border border-slate-200 lg:block focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
                    >
                        <table class="w-full text-left text-sm">
                            <caption class="sr-only">Catatan riwayat pembayaran nota {{ $transaction->transaction_code }}</caption>
                            <thead class="bg-slate-50/80 text-sm font-bold text-slate-500 border-b border-slate-100">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-semibold">Waktu</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Jenis</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Metode</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Kasir</th>
                                    <th scope="col" class="px-4 py-3 font-semibold">Verifikasi</th>
                                    <th scope="col" class="px-4 py-3 text-right font-semibold">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($transaction->payments->sortByDesc('id') as $payment)
                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                        <td class="px-4 py-3 font-semibold text-slate-700 tabular-nums">
                                            {{ $payment->paid_at?->format('d M Y, H:i') ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-slate-600">
                                            <span class="inline-flex rounded-md bg-slate-100 border border-slate-200 px-2 py-0.5 text-sm font-bold text-slate-700">
                                                {{ $payment->payment_type ?? 'Pembayaran' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-semibold text-slate-700">{{ $payment->method }}</td>
                                        <td class="px-4 py-3 text-slate-600 font-medium">{{ $payment->creator?->name ?? 'Kasir' }}</td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-col items-start gap-1">
                                                <x-ui.verification-badge :status="$payment->verification_status" size="sm" />
                                                @if ($payment->proof_file)
                                                    <a
                                                        href="{{ route("{$currentRoutePrefix}.payments.proof", $payment) }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="inline-flex items-center gap-1 rounded text-xs font-semibold text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                                        title="Buka bukti pembayaran"
                                                    >
                                                        <x-lucide-image class="size-3.5" aria-hidden="true" />
                                                        <span>Lihat bukti</span>
                                                    </a>
                                                @endif
                                                @if ($payment->isPendingVerification())
                                                    <a href="{{ route("{$currentRoutePrefix}.payments.show", $payment) }}" class="rounded text-xs font-semibold text-amber-700 hover:text-amber-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600">Tinjau bukti</a>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-right font-bold text-emerald-700 tabular-nums text-sm">
                                            <x-ui.money :value="$payment->amount" />

                                            @if ($payment->cash_received !== null)
                                                <span class="mt-0.5 block text-sm font-normal text-slate-500 tabular-nums">
                                                    Diterima <x-ui.money :value="$payment->cash_received" /> &middot; Kembali <x-ui.money :value="$payment->change_amount" />
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-sm text-slate-500 font-medium">
                                            Belum ada riwayat pembayaran untuk transaksi ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Kartu (mobile & tablet) --}}
                    <div class="space-y-2.5 lg:hidden">
                        @forelse ($transaction->payments->sortByDesc('id') as $payment)
                            <div class="rounded-xl border border-slate-200 p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <p class="text-base font-bold text-slate-900 tabular-nums">
                                            <x-ui.money :value="$payment->amount" />
                                        </p>
                                        <p class="mt-0.5 text-sm text-slate-500 tabular-nums">
                                            {{ $payment->paid_at?->format('d M Y, H:i') ?? '-' }} &middot; {{ $payment->method }}
                                        </p>
                                    </div>

                                    <span class="shrink-0 rounded-md bg-slate-100 border border-slate-200 px-2 py-0.5 text-sm font-bold text-slate-700">
                                        {{ $payment->payment_type ?? 'Pembayaran' }}
                                    </span>
                                </div>

                                <div class="mt-2 flex items-center justify-between gap-2">
                                    <p class="text-sm text-slate-500 font-medium">
                                        Kasir: {{ $payment->creator?->name ?? 'Kasir' }}
                                    </p>
                                    <x-ui.verification-badge :status="$payment->verification_status" size="sm" />
                                </div>
                                @if ($payment->proof_file || $payment->isPendingVerification())
                                    <div class="mt-2 flex flex-wrap items-center gap-3">
                                        @if ($payment->proof_file)
                                            <a
                                                href="{{ route("{$currentRoutePrefix}.payments.proof", $payment) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex min-h-8 pointer-coarse:min-h-11 items-center gap-1 rounded text-xs font-semibold text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                            >
                                                <x-lucide-image class="size-3.5" aria-hidden="true" />
                                                <span>Lihat bukti pembayaran</span>
                                            </a>
                                        @endif
                                        @if ($payment->isPendingVerification())
                                            <a
                                                href="{{ route("{$currentRoutePrefix}.payments.show", $payment) }}"
                                                class="inline-flex min-h-8 pointer-coarse:min-h-11 items-center rounded text-xs font-semibold text-amber-700 hover:text-amber-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600"
                                            >
                                                Tinjau bukti
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                @if ($payment->cash_received !== null)
                                    <p class="mt-1 text-sm text-slate-500 tabular-nums">
                                        Diterima <x-ui.money :value="$payment->cash_received" /> &middot; Kembali <x-ui.money :value="$payment->change_amount" />
                                    </p>
                                @endif
                            </div>
                        @empty
                            <p class="rounded-xl border border-slate-200 px-4 py-6 text-center text-sm text-slate-500 font-medium">
                                Belum ada riwayat pembayaran untuk transaksi ini.
                            </p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Modal catat pembayaran --}}
            @if (! $transaction->isPaidOff())
                <x-ui.sheet
                    id="payment-modal"
                    show="showPaymentModal"
                    title="Catat Pembayaran"
                    description="Nota {{ $transaction->transaction_code }} • Sisa: Rp {{ number_format($remainingAmount, 0, ',', '.') }}"
                    maxWidth="md"
                >
                    <form
                        id="payment-form"
                        target="_self"
                        action="{{ route("{$currentRoutePrefix}.transactions.payments.store", $transaction) }}"
                        method="POST"
                        enctype="multipart/form-data"
                        class="space-y-4"
                        @submit="submitting = true"
                    >
                        @csrf

                        @if ($errors->has('amount') || $errors->has('method') || $errors->has('cash_received') || $errors->has('proof_file'))
                            <div id="payment-error" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm font-semibold text-rose-700" role="alert">
                                {{ $errors->first('amount') ?: ($errors->first('cash_received') ?: ($errors->first('proof_file') ?: $errors->first('method'))) }}
                            </div>
                        @endif

                        <div>
                            <label for="payment-method" class="mb-1.5 block text-sm font-bold text-slate-700">
                                Metode Pembayaran <span class="text-rose-600">*</span>
                            </label>
                            <select
                                name="method"
                                id="payment-method"
                                x-model="method"
                                required
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white pl-3.5 pr-8 text-base sm:text-sm text-slate-800 transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                            >
                                <option value="Tunai">Tunai</option>
                                <option value="QRIS">QRIS</option>
                                <option value="Transfer">Transfer Bank</option>
                            </select>
                        </div>

                        <div>
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <label for="payment-amount" class="block text-sm font-bold text-slate-700">
                                    Nominal Pembayaran (Rp) <span class="text-rose-600">*</span>
                                </label>
                                <span class="text-sm text-slate-500 font-semibold tabular-nums">
                                    Sisa: <x-ui.money :value="$remainingAmount" />
                                </span>
                            </div>

                            <div class="mb-2 flex flex-wrap gap-1.5">
                                <button type="button" @click="paymentAmount = remaining; cashReceived = remaining"
                                    class="min-h-9 pointer-coarse:min-h-11 rounded-lg border border-brand-200 bg-brand-50 px-2.5 text-sm font-bold text-brand-700 transition-colors hover:bg-brand-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer">
                                    Uang Pas
                                </button>
                                @if ($remainingAmount >= 50000)
                                    <button type="button" @click="paymentAmount = 50000; cashReceived = 50000"
                                        class="min-h-9 pointer-coarse:min-h-11 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-sm font-bold text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer">
                                        Rp 50.000
                                    </button>
                                @endif
                                @if ($remainingAmount >= 100000)
                                    <button type="button" @click="paymentAmount = 100000; cashReceived = 100000"
                                        class="min-h-9 pointer-coarse:min-h-11 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-sm font-bold text-slate-700 transition-colors hover:border-slate-300 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer">
                                        Rp 100.000
                                    </button>
                                @endif
                            </div>

                            <input
                                type="number"
                                name="amount"
                                id="payment-amount"
                                x-ref="paymentAmount"
                                x-model="paymentAmount"
                                @input="syncCashToAmount($event)"
                                min="1"
                                max="{{ $remainingAmount }}"
                                inputmode="numeric"
                                required
                                aria-describedby="payment-amount-help"
                                aria-invalid="{{ $errors->has('amount') ? 'true' : 'false' }}"
                                class="min-h-11 w-full rounded-xl border border-slate-300 px-3.5 text-base sm:text-sm font-bold text-slate-900 placeholder:text-slate-500 tabular-nums transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                            />
                            <p id="payment-amount-help" class="mt-1 text-sm text-slate-500 tabular-nums">
                                Sisa tagihan saat ini: <x-ui.money :value="$remainingAmount" />
                            </p>
                        </div>

                        <div x-show="method === 'Tunai'" x-cloak class="space-y-2">
                            <label for="cash-received" class="block text-sm font-bold text-slate-700">
                                Uang Diterima (Rp) <span class="text-rose-600">*</span>
                            </label>
                            <input
                                type="number"
                                name="cash_received"
                                id="cash-received"
                                x-model.number="cashReceived"
                                x-bind:min="paymentAmount"
                                :disabled="method !== 'Tunai'"
                                inputmode="numeric"
                                aria-describedby="cash-help"
                                class="min-h-11 w-full rounded-xl border border-slate-300 px-3.5 text-base sm:text-sm font-bold text-slate-900 placeholder:text-slate-500 tabular-nums transition focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                            />

                            <div id="cash-help" class="min-h-5" role="status" aria-live="polite">
                                <p x-show="shortfall > 0" class="text-sm font-bold text-rose-700 tabular-nums">
                                    Kurang Rp <span class="tabular-nums" x-text="formatRupiah(shortfall)"></span>
                                </p>
                                <p x-show="hasChange" class="text-sm font-bold text-emerald-700 tabular-nums">
                                    Kembalian Rp <span class="tabular-nums" x-text="formatRupiah(change)"></span>
                                </p>
                                <p x-show="isExactCash" class="text-sm font-semibold text-slate-500">
                                    Uang pas.
                                </p>
                            </div>
                        </div>

                        {{-- Area Upload Bukti untuk Transfer & QRIS --}}
                        <div
                            x-show="method === 'Transfer' || method === 'QRIS'"
                            x-cloak
                            class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3.5"
                        >
                            <div class="flex items-center justify-between">
                                <label for="payment-proof-file" class="block text-sm font-bold text-slate-800">
                                    Bukti Pembayaran / Struk
                                    <span class="text-rose-600">*</span>
                                </label>

                                <span class="text-xs text-slate-500">
                                    Maks. 5 MB
                                </span>
                            </div>

                            <p class="text-xs text-slate-500 leading-relaxed">
                                Bukti pembayaran wajib diunggah sebelum pembayaran
                                Transfer atau QRIS disimpan.
                                Format JPG, JPEG, PNG, atau WEBP.
                            </p>

                            <input
                                type="file"
                                name="proof_file"
                                id="payment-proof-file"
                                accept="image/png,image/jpeg,image/webp"
                                x-bind:required="method === 'Transfer' || method === 'QRIS'"
                                @change="handleProofFile($event)"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:min-h-9 file:cursor-pointer file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100"
                            />

                            {{-- Preview bukti pembayaran --}}
                            <template x-if="proofPreviewUrl">
                                <div class="relative mt-2 overflow-hidden rounded-lg border border-slate-200 bg-white p-1">
                                    <img
                                        :src="proofPreviewUrl"
                                        alt="Pratinjau Bukti Pembayaran"
                                        class="max-h-40 w-full object-contain rounded"
                                    />

                                    <button
                                        type="button"
                                        @click="clearProofFile()"
                                        class="absolute top-2 right-2 flex size-8 pointer-coarse:size-11 items-center justify-center rounded-full bg-slate-900/75 text-white transition hover:bg-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white cursor-pointer"
                                        title="Hapus foto"
                                        aria-label="Hapus foto bukti pembayaran"
                                    >
                                        <x-lucide-x class="size-3.5" aria-hidden="true" />
                                    </button>
                                </div>
                            </template>

                            {{-- Checkbox Konfirmasi Kasir --}}
                            <div class="pt-2 border-t border-slate-200/80">
                                <label class="flex items-start gap-2.5 cursor-pointer select-none">
                                    <input
                                        type="checkbox"
                                        name="is_confirmed"
                                        value="1"
                                        x-model="isConfirmed"
                                        class="mt-0.5 size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500 cursor-pointer"
                                    />
                                    <span class="text-xs font-medium text-slate-700 leading-snug">
                                        <strong class="font-bold text-slate-900">Dana sudah masuk ke rekening outlet.</strong>
                                        <span class="block text-slate-500 mt-0.5">Centang agar status langsung <em>Terverifikasi</em> (Lunas). Hapus centang jika butuh verifikasi mutasi oleh Owner.</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                            <x-ui.button
                                type="button"
                                variant="secondary"
                                @click="closePayment()"
                                class="w-full sm:w-auto justify-center cursor-pointer"
                            >
                                Batal
                            </x-ui.button>
                            <x-ui.button
                                type="submit"
                                variant="primary"
                                x-bind:disabled="
                                    submitting ||
                                    (method === 'Tunai' && shortfall > 0) ||
                                    (method !== 'Tunai' && !hasProofFile) ||
                                    !paymentAmount ||
                                    paymentAmount > remaining
                                "
                                class="w-full sm:w-auto justify-center disabled:pointer-events-none disabled:opacity-50 cursor-pointer"
                            >
                                <x-lucide-loader-2 x-show="submitting" x-cloak class="size-4 animate-spin" aria-hidden="true" />
                                <x-lucide-check x-show="!submitting" class="size-4" aria-hidden="true" />
                                <span x-text="submitting ? 'Menyimpan...' : 'Konfirmasi & Simpan'">Konfirmasi & Simpan</span>
                            </x-ui.button>
                        </div>
                    </form>
                </x-ui.sheet>
            @endif
        </div>

        {{-- ============================================================
            UPDATE STATUS OPERASIONAL (DENGAN ROLLBACK GUARD & ALASAN)
        ============================================================= --}}
        @php
            $isTerminal = in_array($statusValue, ['Diambil', 'Dibatalkan']);
        @endphp

        <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex items-center gap-3">
                    <div class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-brand-200/70 bg-brand-50 text-brand-700">
                        <x-lucide-refresh-cw class="size-4" aria-hidden="true" />
                    </div>

                    <div>
                        <h2 class="text-lg font-semibold tracking-tight text-slate-900">
                            Status Operasional Cucian
                        </h2>

                        <p class="mt-0.5 text-sm text-slate-500">
                            Pantau dan perbarui tahap pengerjaan cucian pelanggan.
                        </p>
                    </div>
                </div>

                {{-- Status Saat Ini --}}
                <div>
                    <span class="text-sm font-bold text-slate-500">
                        Status saat ini:
                    </span>

                    <div class="mt-1">
                        <x-ui.status-badge :status="$transaction->status" />
                    </div>
                </div>
            </div>

            {{-- Visual Laundry Pipeline Stepper --}}
            @php
                $steps = [
                    ['id' => 'Diterima', 'number' => 1, 'label' => 'Diterima', 'desc' => 'Antrean Kasir'],
                    ['id' => 'Diproses', 'number' => 2, 'label' => 'Diproses', 'desc' => 'Cuci & Setrika'],
                    ['id' => 'Selesai', 'number' => 3, 'label' => 'Selesai', 'desc' => 'Siap Diambil'],
                    ['id' => 'Diambil', 'number' => 4, 'label' => 'Diambil', 'desc' => 'Diserahkan'],
                ];
                $currentRank = match($statusValue) {
                    'Diterima' => 1,
                    'Diproses' => 2,
                    'Selesai' => 3,
                    'Diambil' => 4,
                    default => 0,
                };
                $nextStatus = match($statusValue) {
                    'Diterima' => 'Diproses',
                    'Diproses' => 'Selesai',
                    'Selesai' => 'Diambil',
                    default => null,
                };
            @endphp

            <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50/60 p-4 sm:p-5">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <span class="text-sm font-bold text-slate-600">Tahap Pengerjaan Laundry</span>
                    <span class="text-sm font-bold text-slate-600 tabular-nums">Tahap {{ $statusValue === 'Dibatalkan' ? 'Dibatalkan' : ($currentRank > 0 ? "{$currentRank} dari 4" : '-') }}</span>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    @foreach ($steps as $step)
                        @php
                            $isPassed = $currentRank > $step['number'];
                            $isCurrent = $currentRank === $step['number'];
                        @endphp
                        <div @class([
                            'relative flex flex-col justify-between rounded-xl border p-3.5 transition-colors select-none',
                            'border-emerald-300 bg-emerald-50/70 text-emerald-950' => $isPassed,
                            'border-brand-500 bg-brand-50/80 text-brand-950 ring-2 ring-brand-500/20' => $isCurrent,
                            'border-slate-200 bg-white text-slate-500 opacity-65' => ! $isPassed && ! $isCurrent,
                        ])>
                            <div class="flex items-center justify-between">
                                <div @class([
                                    'flex size-6 items-center justify-center rounded-full text-xs font-bold',
                                    'bg-emerald-600 text-white' => $isPassed,
                                    'bg-brand-600 text-white motion-safe:animate-pulse' => $isCurrent,
                                    'bg-slate-200 text-slate-600' => ! $isPassed && ! $isCurrent,
                                ])>
                                    @if ($isPassed)
                                        <x-lucide-check class="size-3.5" aria-hidden="true" />
                                    @else
                                        <span>{{ $step['number'] }}</span>
                                    @endif
                                </div>

                                @if ($isCurrent)
                                    <span class="rounded bg-brand-600 px-1.5 py-0.5 text-xs font-bold text-white">Aktif</span>
                                @elseif ($isPassed)
                                    <span class="text-sm font-bold text-emerald-700">Tuntas</span>
                                @endif
                            </div>
                            <div class="mt-2.5">
                                <p class="text-sm font-bold text-slate-900">{{ $step['label'] }}</p>
                                <p class="text-xs text-slate-500 leading-tight mt-0.5">{{ $step['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Tombol Pintasan Aksi Cepat ke Status Berikutnya --}}
                @if ($nextStatus && ! $isTerminal)
                    @if ($nextStatus === 'Diambil' && ! $isPaidOff)
                        <div class="mt-4 flex flex-col gap-3 border-t border-slate-200 pt-3 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm font-medium text-amber-800">
                                Lunasi sisa tagihan terlebih dahulu sebelum menandai cucian sebagai <strong>Diambil</strong>.
                            </p>
                            <x-ui.button
                                type="button"
                                variant="secondary"
                                size="sm"
                                @click="openPayment($event)"
                                class="w-full sm:w-auto inline-flex items-center gap-1.5 cursor-pointer"
                            >
                                <x-lucide-credit-card class="size-3.5" aria-hidden="true" />
                                <span>Catat Pembayaran</span>
                            </x-ui.button>
                        </div>
                    @elseif ($nextStatus === 'Diambil' && $isPaidOff)
                        <div class="mt-4 flex flex-col gap-3 border-t border-slate-200 pt-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-2 text-sm text-slate-700">
                                <x-lucide-zap class="size-4 text-amber-500 fill-amber-500 shrink-0" aria-hidden="true" />
                                <span>Pintasan Cepat: Serahkan cucian ke pelanggan (<strong>Diambil</strong>)</span>
                            </div>
                            <x-ui.button
                                type="button"
                                variant="primary"
                                size="sm"
                                @click="showPickupConfirm = true"
                                class="w-full sm:w-auto inline-flex items-center gap-1.5 cursor-pointer"
                            >
                                <span>Majukan ke Diambil</span>
                                <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                            </x-ui.button>
                        </div>
                    @else
                        <div class="mt-4 flex flex-col gap-3 border-t border-slate-200 pt-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-2 text-sm text-slate-700">
                                <x-lucide-zap class="size-4 text-amber-500 fill-amber-500 shrink-0" aria-hidden="true" />
                                <span>Pintasan Cepat: Majukan ke status berikutnya (<strong>{{ $nextStatus }}</strong>)</span>
                            </div>
                            <form
                                method="POST"
                                action="{{ route("{$currentRoutePrefix}.transactions.status", $transaction) }}"
                            >
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $nextStatus }}">
                                <x-ui.button type="submit" variant="primary" size="sm" class="w-full sm:w-auto inline-flex items-center gap-1.5 cursor-pointer">
                                    <span>Majukan ke {{ $nextStatus }}</span>
                                    <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                                </x-ui.button>
                            </form>
                        </div>
                    @endif
                @endif
            </div>

            @if ($isTerminal)
                {{-- Banner Final / Terminal --}}
                <div class="mt-6 rounded-xl border p-4 {{ $statusValue === 'Diambil' ? 'border-emerald-200 bg-emerald-50/70 text-emerald-950' : 'border-rose-200 bg-rose-50/70 text-rose-950' }}">
                    <div class="flex items-center gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $statusValue === 'Diambil' ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' }}">
                            @if ($statusValue === 'Diambil')
                                <x-lucide-check-circle class="size-5" aria-hidden="true" />
                            @else
                                <x-lucide-x-circle class="size-5" aria-hidden="true" />
                            @endif
                        </div>
                        <div>
                            <h3 class="text-sm font-bold">
                                {{ $statusValue === 'Diambil' ? 'Transaksi Telah Selesai & Cucian Diambil' : 'Transaksi Dibatalkan' }}
                            </h3>
                            <p class="mt-0.5 text-sm {{ $statusValue === 'Diambil' ? 'text-emerald-800' : 'text-rose-800' }}">
                                {{ $statusValue === 'Diambil' ? 'Cucian fisik telah diserahkan kepada pelanggan. Status transaksi ini telah ditutup permanen.' : 'Transaksi ini telah dibatalkan dan tidak dapat diproses lebih lanjut.' }}
                            </p>
                        </div>
                    </div>
                </div>
            @else
                {{-- Form Update dengan Alpine.js Guard --}}
                <form
                    x-data="{
                        submitting: false,
                        showStatusHint: false,
                        currentStatus: @js($statusValue),
                        selectedStatus: @js(old('status', '')),
                        notes: @js(old('notes', '')),
                        rank(s) {
                            return { 'Diterima': 1, 'Diproses': 2, 'Selesai': 3, 'Diambil': 4, 'Dibatalkan': 0 }[s] ?? 0;
                        },
                        isRollback() {
                            if (! this.selectedStatus || this.selectedStatus === this.currentStatus) return false;
                            return this.rank(this.selectedStatus) < this.rank(this.currentStatus);
                        },
                        needsNotes() {
                            return this.isRollback();
                        }
                    }"
                    method="POST"
                    action="{{ route("{$currentRoutePrefix}.transactions.status", $transaction) }}"
                    class="mt-6 space-y-4"
                    @submit="submitting = true"
                >
                    @csrf
                    @method('PATCH')

                    {{-- Error validation alerts --}}
                    @if ($errors->has('status'))
                        <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-3.5 text-sm text-rose-700 font-semibold" role="alert">
                            <p>{{ $errors->first('status') }}</p>
                        </div>
                    @endif

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        {{-- Select Status --}}
                        <div class="flex-1">
                            <label
                                for="status"
                                class="mb-1.5 block text-sm font-bold text-slate-700"
                            >
                                Ubah Status
                            </label>

                            <select
                                name="status"
                                id="status"
                                x-model="selectedStatus"
                                x-ref="statusSelect"
                                required
                                :class="showStatusHint && (! selectedStatus || selectedStatus === currentStatus) ? 'border-rose-300 ring-2 ring-rose-500/20' : ''"
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white pl-3.5 pr-8 text-base sm:text-sm text-slate-800 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20"
                            >
                                <option value="" disabled @selected(! old('status'))>
                                    Pilih status berikutnya...
                                </option>
                                <option value="Diterima" @selected(old('status') === 'Diterima')>
                                    1. Diterima (Antrean Masuk)
                                </option>
                                <option value="Diproses" @selected(old('status') === 'Diproses')>
                                    2. Diproses (Dicuci & Disetrika)
                                </option>
                                <option value="Selesai" @selected(old('status') === 'Selesai')>
                                    3. Selesai (Siap Diambil)
                                </option>
                                <option value="Diambil" @selected(old('status') === 'Diambil') @disabled($statusValue !== 'Selesai' || ! $isPaidOff)>
                                    4. Diambil (Diserahkan ke Pelanggan){{ $statusValue !== 'Selesai' ? ' — wajib Selesai dulu' : (! $isPaidOff ? ' — wajib Lunas dulu' : '') }}
                                </option>
                            </select>
                        </div>

                        {{-- Submit Button --}}
                        <div class="sm:shrink-0">
                            <x-ui.button
                                type="submit"
                                variant="primary"
                                class="w-full sm:w-auto sm:min-w-48 cursor-pointer"
                                x-bind:disabled="submitting"
                                @click="if (! selectedStatus || selectedStatus === currentStatus) { $event.preventDefault(); showStatusHint = true; $refs.statusSelect?.focus(); }"
                            >
                                <x-lucide-loader-2 x-show="submitting" x-cloak class="size-4 animate-spin text-white" aria-hidden="true" />
                                <span x-text="submitting ? 'Menyimpan...' : 'Perbarui Status'">Perbarui Status</span>
                            </x-ui.button>
                        </div>
                    </div>

                    <p
                        x-show="showStatusHint && (! selectedStatus || selectedStatus === currentStatus)"
                        x-cloak
                        class="text-sm font-bold text-rose-700"
                        role="alert"
                    >
                        Pilih status berikutnya dulu sebelum memperbarui.
                    </p>

                    {{-- Dynamic warning & mandatory reason when rolling back --}}
                    <div
                        x-show="needsNotes()"
                        x-cloak
                        x-transition:enter="ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="rounded-xl border border-amber-200 bg-amber-50/70 p-4"
                    >
                        <div class="flex items-start gap-3">
                            <div class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                                <x-lucide-alert-triangle class="size-4" aria-hidden="true" />
                            </div>

                            <div class="flex-1">
                                <p class="text-sm font-bold text-amber-900">
                                    Perhatian: Anda memundurkan status cucian dari
                                    <span x-text="currentStatus"></span> ke <span x-text="selectedStatus"></span>.
                                </p>

                                <p class="mt-0.5 text-sm text-amber-800">
                                    Tuliskan alasan koreksi di bawah ini agar tercatat di audit trail sistem.
                                </p>

                                <div class="mt-3">
                                    <label for="notes" class="mb-1 block text-sm font-bold text-amber-900">
                                        Alasan Koreksi Status <span class="text-rose-600">*</span>
                                    </label>

                                    <textarea
                                        name="notes"
                                        id="notes"
                                        rows="2"
                                        x-model="notes"
                                        :required="needsNotes()"
                                        maxlength="500"
                                        placeholder="Contoh: Salah klik status oleh kasir / pakaian perlu dicuci ulang karena noda belum tuntas"
                                        class="w-full rounded-xl border border-slate-300 bg-white p-2.5 text-base sm:text-sm text-slate-800 placeholder:text-slate-500 outline-none transition focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20"
                                    ></textarea>

                                    @if ($errors->has('notes') && old('status') !== 'Dibatalkan')
                                        <p class="mt-1 text-sm text-rose-700 font-semibold" role="alert">
                                            {{ $errors->first('notes') }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                {{-- Zona berbahaya: pembatalan hanya diizinkan saat status masih Diterima (FR-17 / BUG-34) --}}
                @if ($statusValue === 'Diterima')
                    <div
                        class="mt-6 border-t border-slate-200/90 pt-5"
                        x-data="{
                            confirming: @js(old('status') === 'Dibatalkan'),
                            reason: @js(old('notes', '')),
                            submittingCancel: false
                        }"
                    >
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">Batalkan transaksi</h3>
                                <p class="mt-0.5 text-sm text-slate-500">
                                    Gunakan hanya jika cucian tidak jadi diproses. Tindakan ini permanen.
                                </p>
                            </div>

                            <x-ui.button type="button" variant="danger-outline" size="sm" @click="confirming = true" class="cursor-pointer">
                                Batalkan transaksi
                            </x-ui.button>
                        </div>

                        <div x-show="confirming" x-cloak class="mt-4 rounded-xl border border-rose-200 bg-rose-50/70 p-4">
                            <p class="text-sm font-bold text-rose-900">
                                Batalkan nota {{ $transaction->transaction_code }}?
                            </p>
                            <p class="mt-1 text-sm text-rose-800">
                                {{ $transaction->customer?->name ?? 'Pelanggan umum' }} &middot;
                                Total <span class="whitespace-nowrap font-bold tabular-nums">Rp {{ number_format((float) $transaction->total_amount, 0, ',', '.') }}</span>.
                                Status akan menjadi <strong>Dibatalkan</strong> dan tidak dapat diubah lagi.
                            </p>

                            <form
                                method="POST"
                                action="{{ route("{$currentRoutePrefix}.transactions.status", $transaction) }}"
                                class="mt-3 space-y-3"
                                @submit="if (submittingCancel) { $event.preventDefault(); return; } submittingCancel = true"
                            >
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="Dibatalkan">

                                <div>
                                    <label for="cancel-notes" class="mb-1 block text-sm font-bold text-rose-900">
                                        Alasan pembatalan <span class="text-rose-700">*</span>
                                    </label>
                                    <textarea
                                        name="notes"
                                        id="cancel-notes"
                                        rows="3"
                                        maxlength="500"
                                        required
                                        x-model="reason"
                                        placeholder="Contoh: Pelanggan membatalkan cucian sebelum diproses"
                                        class="w-full rounded-xl border border-rose-300 bg-white p-2.5 text-base sm:text-sm text-slate-800 placeholder:text-slate-500 outline-none transition focus:border-rose-500 focus:ring-2 focus:ring-rose-500/20"
                                    ></textarea>

                                    @if (old('status') === 'Dibatalkan' && $errors->has('notes'))
                                        <p class="mt-1 text-sm text-rose-700 font-semibold" role="alert">
                                            {{ $errors->first('notes') }}
                                        </p>
                                    @endif
                                </div>

                                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                    <x-ui.button type="button" variant="secondary" size="sm" @click="confirming = false" class="w-full sm:w-auto justify-center cursor-pointer">
                                        Batal
                                    </x-ui.button>
                                    <x-ui.button type="submit" variant="danger" size="sm" x-bind:disabled="submittingCancel" class="w-full sm:w-auto justify-center cursor-pointer">
                                        <span x-text="submittingCancel ? 'Membatalkan...' : 'Ya, Batalkan Transaksi'">Ya, Batalkan Transaksi</span>
                                    </x-ui.button>
                                </div>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="mt-6 border-t border-slate-200/90 pt-4">
                        <p class="text-xs text-slate-500">
                            Pembatalan transaksi hanya diizinkan saat status cucian masih <span class="font-semibold text-slate-700">Diterima</span>.
                        </p>
                    </div>
                @endif
            @endif
        </div>

        {{-- ============================================================
            AUDIT TRAIL / RIWAYAT PEMBARUAN STATUS
        ============================================================= --}}
        <details class="group rounded-2xl border border-slate-200 bg-white">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-2xl p-5 transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 [&::-webkit-details-marker]:hidden">
                <div class="flex items-center gap-3">
                    <div class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-brand-200/70 bg-brand-50 text-brand-700">
                        <x-lucide-history class="size-4" aria-hidden="true" />
                    </div>

                    <div>
                        <span id="audit-history-heading" class="block text-lg font-semibold tracking-tight text-slate-900">
                            Riwayat Pembaruan Status
                        </span>
                        <p class="mt-0.5 text-sm text-slate-500">
                            Catatan audit trail seluruh perubahan status pengerjaan cucian.
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <x-ui.badge tone="neutral" size="sm" class="font-bold tabular-nums">
                        {{ $transaction->statusHistories->count() }} catatan
                    </x-ui.badge>

                    <x-lucide-chevron-down class="size-4 text-slate-500 transition-transform group-open:rotate-180" aria-hidden="true" />
                </div>
            </summary>

            <div class="border-t border-slate-100">
                <div
                    tabindex="0"
                    role="region"
                    aria-labelledby="audit-history-heading"
                    class="hidden overflow-x-auto md:block focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
                >
                    <table class="w-full text-left text-sm">
                        <caption class="sr-only">Riwayat pembaruan status cucian untuk nota {{ $transaction->transaction_code }}</caption>
                        <thead class="bg-slate-50/80 text-sm font-bold text-slate-500 border-b border-slate-100">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Waktu Perubahan</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Petugas (Diubah Oleh)</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Catatan / Alasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($transaction->statusHistories->sortByDesc('id') as $history)
                                @php
                                    $histStatus = $history->status instanceof \App\Enums\TransactionStatus
                                        ? $history->status->value
                                        : (string) $history->status;
                                @endphp
                                <tr class="hover:bg-slate-50/60 transition-colors">
                                    <td class="px-5 py-3.5 text-sm text-slate-600">
                                        <div class="font-bold text-slate-800 tabular-nums">
                                            {{ $history->changed_at?->translatedFormat('d F Y, H:i:s') ?? '-' }}
                                        </div>
                                        <div class="mt-0.5 text-sm text-slate-500 font-medium">
                                            {{ $history->changed_at?->diffForHumans() }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <x-ui.status-badge :status="$histStatus" size="sm" />
                                    </td>
                                    <td class="px-5 py-3.5 text-sm font-bold text-slate-700">
                                        <div class="flex items-center gap-2">
                                            <div class="flex size-6 items-center justify-center rounded-full bg-slate-100 border border-slate-200 text-sm font-bold text-slate-600">
                                                {{ strtoupper(substr($history->changedBy?->name ?? 'S', 0, 1)) }}
                                            </div>
                                            <span>{{ $history->changedBy?->name ?? 'Sistem' }}</span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-sm text-slate-600">
                                        @if ($history->notes)
                                            <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1 text-sm font-medium text-amber-800 border border-amber-200">
                                                <x-lucide-info class="size-3.5 shrink-0 text-amber-600" aria-hidden="true" />
                                                <span>{{ $history->notes }}</span>
                                            </span>
                                        @else
                                            <span class="text-slate-500">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500 font-medium">
                                        Belum ada catatan riwayat status untuk transaksi ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Kartu (mobile) --}}
                <div class="divide-y divide-slate-100 md:hidden">
                    @forelse ($transaction->statusHistories->sortByDesc('id') as $history)
                        @php
                            $histStatus = $history->status instanceof \App\Enums\TransactionStatus
                                ? $history->status->value
                                : (string) $history->status;
                        @endphp
                        <div class="space-y-2 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-800 tabular-nums">
                                        {{ $history->changed_at?->translatedFormat('d M Y, H:i') ?? '-' }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        {{ $history->changedBy?->name ?? 'Sistem' }}
                                        <span class="mx-1 text-slate-500" aria-hidden="true">&middot;</span>
                                        {{ $history->changed_at?->diffForHumans() }}
                                    </p>
                                </div>
                                <x-ui.status-badge :status="$histStatus" size="sm" class="shrink-0" />
                            </div>
                            @if ($history->notes)
                                <div class="flex items-start gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-2 text-xs font-medium text-amber-800">
                                    <x-lucide-info class="mt-0.5 size-3.5 shrink-0 text-amber-600" aria-hidden="true" />
                                    <span>{{ $history->notes }}</span>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="px-4 py-8 text-center text-sm font-medium text-slate-500">
                            Belum ada catatan riwayat status untuk transaksi ini.
                        </p>
                    @endforelse
                </div>
            </div>
        </details>

    </div>

</x-layouts::app>
