@php
    $routePrefix = request()->routeIs('admin.*') ? 'admin' : 'staff';
    $currentStatus = request('status');
    $currentPayment = request('payment');
    $hasFilters = request()->filled('search') || request()->filled('status') || request()->filled('payment');
    $allTransactionIds = $transactions->pluck('id')->all();

    $transactionsPayloadMap = $transactions->getCollection()->mapWithKeys(function ($transaction) use ($routePrefix) {
        $totalWeight = (float) $transaction->details->sum('weight');
        $firstService = $transaction->details->first()?->service?->name ?? 'Layanan Laundry';
        $itemCount = $transaction->details->count();
        $statusValue = $transaction->status instanceof \App\Enums\TransactionStatus ? $transaction->status->value : (string) $transaction->status;
        $paymentStatusValue = $transaction->payment_status instanceof \App\Enums\PaymentStatus ? $transaction->payment_status->value : (string) $transaction->payment_status;
        $isOverdue = $transaction->estimated_completed_at
            && $transaction->estimated_completed_at->isPast()
            && !in_array($statusValue, ['Selesai', 'Diambil', 'Dibatalkan']);
        $initials = strtoupper(substr($transaction->customer?->name ?? 'P', 0, 1));
        $isStorageOverdue = $transaction->isStorageOverdue(14);
        $daysInStorage = $isStorageOverdue && $transaction->updated_at ? (int) $transaction->updated_at->diffInDays(now()) : 0;
        $cleanPhone = preg_replace('/[^0-9]/', '', $transaction->customer?->phone ?? '');
        if (str_starts_with($cleanPhone, '620')) {
            $cleanPhone = '62'.substr($cleanPhone, 3);
        } elseif (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62'.substr($cleanPhone, 1);
        } elseif (str_starts_with($cleanPhone, '8')) {
            $cleanPhone = '62'.$cleanPhone;
        }
        $normalizedPhone = (strlen($cleanPhone) >= 9 && strlen($cleanPhone) <= 15) ? $cleanPhone : null;
        $remainingText = (float) $transaction->remaining_amount > 0 ? ' dengan sisa tagihan Rp ' . number_format($transaction->remaining_amount, 0, ',', '.') : ' (sudah lunas)';
        $waMsg = rawurlencode("Halo Kak " . ($transaction->customer?->name ?? 'Pelanggan') . ", cucian Anda di CUCI.IN (Nota: {$transaction->transaction_code}) telah selesai dan siap diambil (sudah {$daysInStorage} hari di rak{$remainingText}). Mohon dapat segera diambil di outlet ya Kak. Terima kasih.");
        $waReminderUrl = $normalizedPhone ? "https://wa.me/{$normalizedPhone}?text={$waMsg}" : null;

        return [
            $transaction->id => [
                'id' => $transaction->id,
                'code' => $transaction->transaction_code,
                'created_at' => $transaction->created_at?->format('d M Y, H:i'),
                'customer_name' => $transaction->customer?->name ?? 'Pelanggan umum',
                'customer_phone' => $transaction->customer?->phone ?? '-',
                'customer_address' => $transaction->customer?->address ?? '-',
                'initials' => $initials,
                'status' => $statusValue,
                'payment_status' => $paymentStatusValue,
                'total_amount' => (float) $transaction->total_amount,
                'total_formatted' => 'Rp ' . number_format($transaction->total_amount, 0, ',', '.'),
                'paid_amount' => (float) $transaction->total_paid,
                'paid_formatted' => 'Rp ' . number_format($transaction->total_paid, 0, ',', '.'),
                'remaining_amount' => (float) $transaction->remaining_amount,
                'remaining_formatted' => 'Rp ' . number_format($transaction->remaining_amount, 0, ',', '.'),
                'total_weight' => number_format((float) $totalWeight, 2, ',', '.'),
                'first_service' => $firstService,
                'item_count' => $itemCount,
                'estimated_at' => $transaction->estimated_completed_at?->format('d M Y, H:i'),
                'is_overdue' => $isOverdue,
                'is_storage_overdue' => $isStorageOverdue,
                'days_in_storage' => $daysInStorage,
                'wa_reminder_url' => $waReminderUrl,
                'whatsapp_share_url' => $transaction->whatsapp_share_url,
                'notes' => $transaction->notes ?? '',
                'items' => $transaction->details->map(fn($d) => [
                    'service' => $d->service?->name ?? 'Layanan Laundry',
                    'weight' => number_format((float) $d->weight, 2, ',', '.'),
                    'unit' => $d->service?->unit === 'meter' ? 'm²' : ($d->service?->unit ?? 'kg'),
                    'price_formatted' => 'Rp ' . number_format((float) $d->unit_price, 0, ',', '.'),
                    'subtotal_formatted' => 'Rp ' . number_format((float) $d->subtotal, 0, ',', '.'),
                    'notes' => $d->notes ?? '',
                ])->values()->all(),
                'payments' => $transaction->payments->map(fn($p) => [
                    'id' => $p->id,
                    'amount_formatted' => 'Rp ' . number_format($p->amount, 0, ',', '.'),
                    'method' => $p->method ?? 'Tunai',
                    'created_at' => $p->paid_at?->format('d M Y, H:i') ?? $p->created_at?->format('d M Y, H:i'),
                    'status' => $p->verification_status ?? 'Terverifikasi',
                ])->values()->all(),
                'show_url' => route($routePrefix . '.transactions.show', $transaction),
                'print_url' => route($routePrefix . '.transactions.print', $transaction),
                'status_url' => route($routePrefix . '.transactions.status', $transaction),
                'payment_url' => route($routePrefix . '.transactions.payments.store', $transaction),
            ],
        ];
    })->all();
@endphp

<x-layouts::app title="Kelola Transaksi">

    <x-slot:actions>
        <x-ui.button
            :href="route($routePrefix . '.transactions.create')"
            size="sm"
            aria-label="Buka Kasir POS"
            class="shrink-0 whitespace-nowrap gap-1.5"
        >
            <x-lucide-plus class="size-4 shrink-0" aria-hidden="true" />
            <span class="sm:hidden">Kasir POS</span>
            <span class="hidden sm:inline">Buka Kasir POS</span>
            <kbd class="hidden rounded-md border border-brand-600/40 bg-brand-800/80 px-1.5 py-0.5 font-mono text-xs font-bold text-white lg:inline">F2</kbd>
        </x-ui.button>
    </x-slot>

    <div class="space-y-6 pb-4 lg:pb-0" x-data="{
        trxMap: {{ Js::from($transactionsPayloadMap) }},
        selectedTrx: null,
        isDrawerOpen: false,
        detailTab: 'items',
        isSubmitting: false,
        showCustomPay: false,
        showAdvancedStatus: false,

        selectedIds: [],
        selectAll: false,
        allIds: {{ Js::from($allTransactionIds) }},

        // Edit status model
        newStatus: '',
        statusNotes: '',

        // Payment form model
        payAmount: 0,
        payMethod: 'Tunai',
        cashReceived: 0,
        get changeAmount() {
            if (this.payMethod !== 'Tunai') return 0;
            const received = Number(this.cashReceived) || 0;
            const pay = Number(this.payAmount) || 0;
            return Math.max(0, received - pay);
        },

        // Toast notification model
        toast: {
            show: false,
            message: '',
            type: 'success'
        },
        toastTimeout: null,
        showToast(message, type = 'success') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.show = true;
            if (this.toastTimeout) clearTimeout(this.toastTimeout);
            this.toastTimeout = setTimeout(() => {
                this.toast.show = false;
            }, 3000);
        },

        rank(s) {
            return { 'Diterima': 1, 'Diproses': 2, 'Selesai': 3, 'Diambil': 4, 'Dibatalkan': 0 }[s] ?? 0;
        },
        isTerminal() {
            return this.selectedTrx?.status === 'Diambil' || this.selectedTrx?.status === 'Dibatalkan';
        },
        isRollback(targetStatus) {
            if (!this.selectedTrx || !targetStatus || targetStatus === 'Dibatalkan' || this.isTerminal()) return false;
            return this.rank(targetStatus) < this.rank(this.selectedTrx.status);
        },
        canSelectStatus(stOption) {
            if (this.isTerminal()) return false;
            if (stOption === 'Dibatalkan' && this.selectedTrx?.status !== 'Diterima') return false;
            if (stOption === 'Diambil' && (this.selectedTrx?.status !== 'Selesai' || (this.selectedTrx?.remaining_amount || 0) > 0)) return false;
            return true;
        },
        canSubmitStatus() {
            if (!this.selectedTrx || this.isTerminal()) return false;
            const statusChanged = this.newStatus !== this.selectedTrx.status;
            const notesChanged = (this.statusNotes || '').trim() !== (this.selectedTrx.notes || '').trim();

            if (!statusChanged && !notesChanged) return false;

            if (this.isRollback(this.newStatus) && (!this.statusNotes || this.statusNotes.trim().length === 0)) {
                return false;
            }

            if (this.newStatus === 'Dibatalkan' && this.selectedTrx.status !== 'Diterima') {
                return false;
            }

            if (this.newStatus === 'Dibatalkan' && (!this.statusNotes || this.statusNotes.trim().length === 0)) {
                return false;
            }

            if (this.newStatus === 'Diambil' && (this.selectedTrx?.status !== 'Selesai' || (this.selectedTrx?.remaining_amount || 0) > 0)) {
                return false;
            }

            return true;
        },

        copied: false,
        copyCode(code) {
            if (!code) return;
            navigator.clipboard.writeText(code);
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        },

        openDrawer(param) {
            const id = typeof param === 'object' && param !== null ? param.id : param;
            this.selectedTrx = this.trxMap[id] || param;
            if (!this.selectedTrx) return;

            this.isDrawerOpen = true;
            this.newStatus = this.selectedTrx.status;
            this.statusNotes = this.selectedTrx.notes || '';
            this.payAmount = this.selectedTrx.remaining_amount || 0;
            this.cashReceived = this.selectedTrx.remaining_amount || 0;
            this.payMethod = 'Tunai';
            this.showCustomPay = false;
            this.showAdvancedStatus = false;
            this.detailTab = 'items';
        },
        closeDrawer() {
            this.isDrawerOpen = false;
        },

        // Asynchronous Status Advance (1-Click)
        async advanceStatus(targetStatus) {
            if (!this.selectedTrx || this.isSubmitting) return;

            if (targetStatus === 'Dibatalkan' && this.selectedTrx.status !== 'Diterima') {
                this.showToast('Pembatalan transaksi hanya diizinkan pada status Diterima.', 'error');
                return;
            }

            if (targetStatus === 'Diambil' && this.selectedTrx.status !== 'Selesai') {
                this.showToast('Cucian hanya dapat ditandai Diambil setelah berstatus Selesai.', 'error');
                return;
            }

            if (targetStatus === 'Diambil' && (this.selectedTrx.remaining_amount || 0) > 0) {
                this.showToast('Cucian belum dapat diserahkan karena pembayaran belum lunas.', 'error');
                return;
            }

            if ((this.isRollback(targetStatus) || targetStatus === 'Dibatalkan') && (!this.statusNotes || this.statusNotes.trim().length === 0)) {
                this.showToast('Wajib mengisi memo/alasan sebelum memundurkan atau membatalkan status.', 'error');
                return;
            }

            this.isSubmitting = true;

            try {
                const res = await fetch(this.selectedTrx.status_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        _method: 'PATCH',
                        status: targetStatus,
                        notes: this.statusNotes || this.selectedTrx.notes || ''
                    })
                });

                const data = await res.json();

                if (res.ok && data.success) {
                    const updated = data.transaction;
                    this.selectedTrx.status = updated.status;
                    this.selectedTrx.notes = updated.notes;
                    if (updated.payment_status !== undefined) {
                        this.selectedTrx.payment_status = updated.payment_status;
                    }
                    if (updated.remaining_amount !== undefined) {
                        this.selectedTrx.remaining_amount = updated.remaining_amount;
                        this.selectedTrx.remaining_formatted = 'Rp ' + Number(updated.remaining_amount).toLocaleString('id-ID');
                    }
                    this.newStatus = updated.status;
                    this.statusNotes = updated.notes || '';

                    if (this.trxMap[this.selectedTrx.id]) {
                        this.trxMap[this.selectedTrx.id].status = updated.status;
                        this.trxMap[this.selectedTrx.id].notes = updated.notes;
                        if (updated.payment_status !== undefined) {
                            this.trxMap[this.selectedTrx.id].payment_status = updated.payment_status;
                        }
                        if (updated.remaining_amount !== undefined) {
                            this.trxMap[this.selectedTrx.id].remaining_amount = updated.remaining_amount;
                            this.trxMap[this.selectedTrx.id].remaining_formatted = 'Rp ' + Number(updated.remaining_amount).toLocaleString('id-ID');
                        }
                    }

                    this.showAdvancedStatus = false;
                    this.showToast(data.message || 'Status berhasil diperbarui.', 'success');
                } else {
                    let errorMsg = data?.message || 'Gagal memperbarui status transaksi.';
                    if (data?.errors) {
                        const firstKey = Object.keys(data.errors)[0];
                        if (firstKey && data.errors[firstKey]?.[0]) {
                            errorMsg = data.errors[firstKey][0];
                        }
                    }
                    this.showToast(errorMsg, 'error');
                }
            } catch (err) {
                this.showToast('Terjadi gangguan koneksi jaringan.', 'error');
            } finally {
                this.isSubmitting = false;
            }
        },

        // Asynchronous Memo Save
        async saveNotes() {
            if (!this.selectedTrx || this.isSubmitting) return;

            this.isSubmitting = true;

            try {
                const res = await fetch(this.selectedTrx.status_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        _method: 'PATCH',
                        status: this.selectedTrx.status,
                        notes: this.statusNotes
                    })
                });

                const data = await res.json();

                if (res.ok && data.success) {
                    const updated = data.transaction;
                    this.selectedTrx.notes = updated.notes;

                    if (this.trxMap[this.selectedTrx.id]) {
                        this.trxMap[this.selectedTrx.id].notes = updated.notes;
                    }

                    this.showToast('Memo catatan cucian berhasil disimpan.', 'success');
                } else {
                    let errorMsg = data?.message || 'Gagal menyimpan catatan.';
                    if (data?.errors) {
                        const firstKey = Object.keys(data.errors)[0];
                        if (firstKey && data.errors[firstKey]?.[0]) {
                            errorMsg = data.errors[firstKey][0];
                        }
                    }
                    this.showToast(errorMsg, 'error');
                }
            } catch (err) {
                this.showToast('Terjadi gangguan koneksi jaringan.', 'error');
            } finally {
                this.isSubmitting = false;
            }
        },

        // Asynchronous 1-Click Exact Cash Payment
        async quickPayExact() {
            if (!this.selectedTrx || this.isSubmitting || (this.selectedTrx.remaining_amount || 0) <= 0) return;

            this.isSubmitting = true;

            try {
                const res = await fetch(this.selectedTrx.payment_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        method: 'Tunai',
                        amount: this.selectedTrx.remaining_amount,
                        cash_received: this.selectedTrx.remaining_amount
                    })
                });

                const data = await res.json();

                if (res.ok && data.success) {
                    this.applyPaymentResult(data);
                    this.showToast(data.message || 'Pelunasan tagihan berhasil dicatat.', 'success');
                } else {
                    let errorMsg = data?.message || 'Gagal mencatat pelunasan.';
                    if (data?.errors) {
                        const firstKey = Object.keys(data.errors)[0];
                        if (firstKey && data.errors[firstKey]?.[0]) {
                            errorMsg = data.errors[firstKey][0];
                        }
                    }
                    this.showToast(errorMsg, 'error');
                }
            } catch (err) {
                this.showToast('Terjadi gangguan koneksi jaringan.', 'error');
            } finally {
                this.isSubmitting = false;
            }
        },

        // Asynchronous Custom Payment Submission
        async submitCustomPayment() {
            if (!this.selectedTrx || this.isSubmitting) return;

            const amount = Number(this.payAmount) || 0;
            if (amount <= 0) {
                this.showToast('Nominal bayar harus lebih dari 0.', 'error');
                return;
            }

            if (this.payMethod === 'Tunai' && (Number(this.cashReceived) || 0) < amount) {
                this.showToast('Uang diterima kurang dari nominal pembayaran.', 'error');
                return;
            }

            this.isSubmitting = true;

            try {
                const res = await fetch(this.selectedTrx.payment_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        method: this.payMethod,
                        amount: amount,
                        cash_received: this.payMethod === 'Tunai' ? Number(this.cashReceived) : null
                    })
                });

                const data = await res.json();

                if (res.ok && data.success) {
                    this.applyPaymentResult(data);
                    this.showCustomPay = false;
                    this.showToast(data.message || 'Pembayaran berhasil disimpan.', 'success');
                } else {
                    let errorMsg = data?.message || 'Gagal menyimpan pembayaran.';
                    if (data?.errors) {
                        const firstKey = Object.keys(data.errors)[0];
                        if (firstKey && data.errors[firstKey]?.[0]) {
                            errorMsg = data.errors[firstKey][0];
                        }
                    }
                    this.showToast(errorMsg, 'error');
                }
            } catch (err) {
                this.showToast('Terjadi gangguan koneksi jaringan.', 'error');
            } finally {
                this.isSubmitting = false;
            }
        },

        applyPaymentResult(data) {
            if (!data.transaction) return;
            const t = data.transaction;

            this.selectedTrx.paid_amount = t.paid_amount;
            this.selectedTrx.paid_formatted = t.paid_formatted;
            this.selectedTrx.remaining_amount = t.remaining_amount;
            this.selectedTrx.remaining_formatted = t.remaining_formatted;
            this.selectedTrx.payment_status = t.payment_status;
            this.selectedTrx.payments = t.payments;

            this.payAmount = t.remaining_amount;
            this.cashReceived = t.remaining_amount;

            if (this.trxMap[this.selectedTrx.id]) {
                this.trxMap[this.selectedTrx.id].paid_amount = t.paid_amount;
                this.trxMap[this.selectedTrx.id].paid_formatted = t.paid_formatted;
                this.trxMap[this.selectedTrx.id].remaining_amount = t.remaining_amount;
                this.trxMap[this.selectedTrx.id].remaining_formatted = t.remaining_formatted;
                this.trxMap[this.selectedTrx.id].payment_status = t.payment_status;
                this.trxMap[this.selectedTrx.id].payments = t.payments;
            }
        },

        toggleSelectAll() {
            this.selectAll = !this.selectAll;
            this.selectedIds = this.selectAll ? [...this.allIds] : [];
        },
        toggleSelect(id) {
            const idx = this.selectedIds.indexOf(id);
            if (idx > -1) {
                this.selectedIds.splice(idx, 1);
                this.selectAll = false;
            } else {
                this.selectedIds.push(id);
                if (this.selectedIds.length === this.allIds.length) {
                    this.selectAll = true;
                }
            }
        },

        initShortcuts() {
            window.addEventListener('keydown', (e) => {
                if (e.isComposing || e.keyCode === 229) {
                    return;
                }

                const noModifier = !e.altKey && !e.ctrlKey && !e.metaKey && !e.shiftKey;
                const isTypingField = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)
                    || document.activeElement?.isContentEditable;

                if (e.key === 'Escape' && this.isDrawerOpen) {
                    this.closeDrawer();
                } else if (noModifier && e.key === '/' && !isTypingField && !this.isDrawerOpen) {
                    e.preventDefault();
                    document.getElementById('search')?.focus();
                } else if (noModifier && e.key === 'F2' && !isTypingField && !this.isDrawerOpen) {
                    e.preventDefault();
                    window.location.href = '{{ route($routePrefix . '.transactions.create') }}';
                }
            });
        }
    }" x-init="initShortcuts()">

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Transaksi Cucian</h1>
            <p class="mt-2 text-sm text-slate-600">Cari nota, perbarui status cucian, dan catat pembayaran pelanggan.</p>
        </div>

        {{-- Flash message --}}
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
            <x-ui.alert variant="destructive" dismissible>
                <div class="space-y-1">
                    <p class="font-bold text-sm">Perhatian:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </x-ui.alert>
        @endif

        {{-- Filter & Search Card --}}
        <search class="block rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <form
                method="GET"
                action="{{ route($routePrefix . '.transactions.index') }}"
                class="flex flex-col gap-3 sm:flex-row sm:items-end"
            >
                @if (request()->filled('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif

                {{-- Input Pencarian --}}
                <div class="relative min-w-0 flex-1">
                    <label for="search" class="mb-1.5 block text-sm font-bold text-slate-700">
                        Cari Transaksi
                    </label>
                    <div class="relative">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                            <x-lucide-search class="size-4" aria-hidden="true" />
                        </div>
                        <input
                            type="search"
                            name="search"
                            id="search"
                            value="{{ request('search') }}"
                            spellcheck="false"
                            autocomplete="off"
                            enterkeyhint="search"
                            placeholder="Nomor nota atau nama pelanggan..."
                            class="min-h-11 w-full rounded-xl border border-slate-300 bg-slate-50/50 py-2.5 pl-10 pr-4 text-base text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm lg:pr-10"
                        >
                        <div class="pointer-events-none absolute inset-y-0 right-0 hidden items-center pr-3 lg:flex">
                            <kbd class="rounded-md border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-bold text-slate-500" title="Tekan '/' untuk fokus">/</kbd>
                        </div>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="flex w-full shrink-0 items-center gap-2 sm:w-auto">
                    @if ($hasFilters)
                        <x-ui.button
                            :href="route($routePrefix . '.transactions.index')"
                            variant="secondary"
                            size="md"
                            class="flex-1 whitespace-nowrap sm:flex-initial"
                        >
                            <x-lucide-rotate-ccw class="size-4 shrink-0 text-slate-500" aria-hidden="true" />
                            <span>Reset</span>
                        </x-ui.button>
                    @endif
                    <x-ui.button
                        type="submit"
                        variant="primary"
                        size="md"
                        class="flex-1 whitespace-nowrap sm:flex-initial"
                    >
                        <x-lucide-search class="size-4 shrink-0" aria-hidden="true" />
                        <span>Cari</span>
                    </x-ui.button>
                </div>
            </form>
        </search>

        {{-- Quick Status Filter Tabs --}}
        <nav aria-label="Filter status cucian" class="-mx-1 flex items-center gap-2 overflow-x-auto px-1 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0">
            @php
                $statusTabs = [
                    ['label' => 'Semua Nota', 'status' => null],
                    ['label' => 'Diterima', 'status' => 'Diterima'],
                    ['label' => 'Diproses', 'status' => 'Diproses'],
                    ['label' => 'Selesai (Siap Ambil)', 'status' => 'Selesai'],
                    ['label' => 'Lewat Simpan (>14 Hari)', 'status' => 'unclaimed', 'count' => $unclaimedCount ?? 0],
                    ['label' => 'Sudah Diambil', 'status' => 'Diambil'],
                    ['label' => 'Dibatalkan', 'status' => 'Dibatalkan'],
                ];
            @endphp

            @foreach ($statusTabs as $tab)
                @php
                    $isActive = ($tab['status'] === null && $currentStatus === null) || ($currentStatus === $tab['status']);
                @endphp
                <a
                    href="{{ route($routePrefix . '.transactions.index', array_filter(array_merge(request()->except(['page', 'status']), ['status' => $tab['status']]))) }}"
                    @if ($isActive) aria-current="page" @endif
                    class="inline-flex min-h-11 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl border px-3.5 py-2 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 {{ $isActive ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900' }}"
                >
                    <span>{{ $tab['label'] }}</span>
                    @if (!empty($tab['count']))
                        <span class="rounded-full bg-rose-600 px-1.5 py-0.5 font-mono text-xs font-bold text-white">{{ $tab['count'] }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        {{-- Daftar Transaksi --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-4 py-3.5 sm:px-5">
                <div class="flex items-center gap-3">
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <x-lucide-receipt class="size-5" aria-hidden="true" />
                    </div>

                    <div>
                        <h2 id="staff-transactions-heading" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Daftar Nota Transaksi</h2>
                        <p class="text-xs text-slate-500 sm:text-sm">
                            Menampilkan <span class="font-mono font-bold tabular-nums text-slate-800">{{ $transactions->total() }}</span> nota tercatat
                        </p>
                    </div>
                </div>
            </div>

            {{-- Tabel Desktop (>=xl) --}}
            <div
                tabindex="0"
                role="region"
                aria-labelledby="staff-transactions-heading"
                class="hidden overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 xl:block"
            >
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Daftar nota transaksi laundry</caption>
                    <thead class="border-b border-slate-200/80 bg-slate-50/75 text-xs font-bold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th scope="col" class="w-10 py-3 pl-4 pr-2 text-center">
                                <input
                                    type="checkbox"
                                    :checked="selectAll"
                                    @change="toggleSelectAll()"
                                    aria-label="Pilih semua transaksi di halaman ini"
                                    class="size-4 rounded border-slate-300 text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                >
                            </th>
                            <th scope="col" class="px-3 py-3">Kode Nota</th>
                            <th scope="col" class="px-3 py-3">Pelanggan</th>
                            <th scope="col" class="px-3 py-3">Layanan &amp; Bobot</th>
                            <th scope="col" class="px-3 py-3">Total &amp; Pembayaran</th>
                            <th scope="col" class="px-3 py-3">Status</th>
                            <th scope="col" class="py-3 pl-3 pr-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($transactions as $transaction)
                            @php
                                $totalWeight = (float) $transaction->details->sum('weight');
                                $firstService = $transaction->details->first()?->service?->name ?? 'Layanan Laundry';
                                $itemCount = $transaction->details->count();
                                $statusValue = $transaction->status instanceof \App\Enums\TransactionStatus ? $transaction->status->value : (string) $transaction->status;
                                $paymentStatusValue = $transaction->payment_status instanceof \App\Enums\PaymentStatus ? $transaction->payment_status->value : (string) $transaction->payment_status;
                                $isOverdue = $transaction->estimated_completed_at
                                    && $transaction->estimated_completed_at->isPast()
                                    && !in_array($statusValue, ['Selesai', 'Diambil', 'Dibatalkan']);
                                $initials = strtoupper(substr($transaction->customer?->name ?? 'P', 0, 1));
                            @endphp
                            <tr
                                class="group cursor-pointer transition-colors hover:bg-brand-50/30"
                                :class="{ 'bg-brand-50/70 ring-1 ring-inset ring-brand-300': selectedTrx?.id === {{ $transaction->id }} }"
                                @click="openDrawer({{ $transaction->id }})"
                            >
                                {{-- Checkbox --}}
                                <td class="w-10 py-3.5 pl-4 pr-2 text-center" @click.stop>
                                    <input
                                        type="checkbox"
                                        :checked="selectedIds.includes({{ $transaction->id }})"
                                        @change="toggleSelect({{ $transaction->id }})"
                                        aria-label="Pilih transaksi {{ $transaction->transaction_code }}"
                                        class="size-4 rounded border-slate-300 text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                    >
                                </td>

                                {{-- Kode Nota --}}
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    <button
                                        type="button"
                                        @click.stop="openDrawer({{ $transaction->id }})"
                                        class="rounded text-left font-mono text-sm font-bold tracking-tight text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                    >
                                        {{ $transaction->transaction_code }}
                                    </button>
                                    <p class="mt-0.5 font-mono text-xs tabular-nums text-slate-500">
                                        {{ $transaction->created_at?->format('d M Y, H:i') }}
                                    </p>
                                </td>

                                {{-- Pelanggan --}}
                                <td class="px-3 py-3.5">
                                    <div class="flex min-w-0 max-w-[180px] items-center gap-2.5">
                                        <div class="flex size-7 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-100 text-xs font-bold text-slate-700">
                                            {{ $initials }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-slate-800" title="{{ $transaction->customer?->name ?? 'Pelanggan umum' }}">
                                                {{ $transaction->customer?->name ?? 'Pelanggan umum' }}
                                            </p>
                                            @if ($transaction->customer?->phone)
                                                @if ($transaction->whatsapp_share_url)
                                                    <a
                                                        href="{{ $transaction->whatsapp_share_url }}"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="mt-0.5 inline-flex items-center gap-1 rounded font-mono text-xs tabular-nums text-slate-500 transition hover:text-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                                        title="Kirim nota via WhatsApp"
                                                        @click.stop
                                                    >
                                                        <x-lucide-message-circle class="size-3 shrink-0 text-emerald-600" aria-hidden="true" />
                                                        <span>{{ $transaction->customer->phone }}</span>
                                                    </a>
                                                @else
                                                    <p class="mt-0.5 font-mono text-xs tabular-nums text-slate-500">
                                                        {{ $transaction->customer->phone }}
                                                    </p>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- Layanan & Bobot --}}
                                <td class="px-3 py-3.5">
                                    <div class="max-w-[165px]">
                                        <p class="truncate text-sm font-semibold text-slate-800" title="{{ $firstService }}">
                                            {{ $firstService }}
                                        </p>
                                        <p class="mt-0.5 font-mono text-xs tabular-nums text-slate-500">
                                            {{ number_format((float) $totalWeight, 2, ',', '.') }} kg
                                            @if ($itemCount > 1)
                                                <span class="font-sans text-slate-500">&middot; +{{ $itemCount - 1 }} item</span>
                                            @endif
                                        </p>
                                    </div>
                                </td>

                                {{-- Total & Pembayaran Dinamis --}}
                                <td class="px-3 py-3.5">
                                    <x-ui.money :value="$transaction->total_amount" class="font-mono text-sm font-bold tabular-nums text-slate-900" />
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="inline-flex shrink-0 items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset transition-colors duration-200"
                                            :class="{
                                                'bg-emerald-50 text-emerald-700 ring-emerald-600/20': (trxMap[{{ $transaction->id }}]?.payment_status ?? '{{ $paymentStatusValue }}') === 'Lunas',
                                                'bg-amber-50 text-amber-800 ring-amber-600/25': ['DP', 'Perlu Refund'].includes(trxMap[{{ $transaction->id }}]?.payment_status ?? '{{ $paymentStatusValue }}'),
                                                'bg-slate-100 text-slate-700 ring-slate-500/20': (trxMap[{{ $transaction->id }}]?.payment_status ?? '{{ $paymentStatusValue }}') === 'Dibatalkan',
                                                'bg-rose-50 text-rose-700 ring-rose-600/20': (trxMap[{{ $transaction->id }}]?.payment_status ?? '{{ $paymentStatusValue }}') === 'Belum Bayar'
                                            }"
                                            x-text="trxMap[{{ $transaction->id }}]?.payment_status ?? '{{ $paymentStatusValue }}'"
                                        >{{ $paymentStatusValue }}</span>

                                        <template x-if="(trxMap[{{ $transaction->id }}]?.remaining_amount ?? {{ (float) $transaction->remaining_amount }}) > 0">
                                            <span class="whitespace-nowrap font-mono text-xs font-bold tabular-nums text-rose-600">
                                                Sisa <span x-text="trxMap[{{ $transaction->id }}]?.remaining_formatted ?? 'Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}'">Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}</span>
                                            </span>
                                        </template>
                                    </div>
                                </td>

                                {{-- Status Operasional Dinamis --}}
                                <td class="px-3 py-3.5">
                                    <span
                                        class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset transition-colors duration-200"
                                        :class="{
                                            'bg-sky-50 text-sky-700 ring-sky-600/20': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Diterima',
                                            'bg-amber-50 text-amber-800 ring-amber-600/25': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Diproses',
                                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Selesai',
                                            'bg-slate-100 text-slate-700 ring-slate-400/20': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Diambil',
                                            'bg-rose-50 text-rose-700 ring-rose-600/20': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Dibatalkan'
                                        }"
                                    >
                                        <span
                                            class="size-1.5 rounded-full"
                                            aria-hidden="true"
                                            :class="{
                                                'bg-sky-500': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Diterima',
                                                'bg-amber-500 animate-pulse': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Diproses',
                                                'bg-emerald-500': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Selesai',
                                                'bg-slate-500': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Diambil',
                                                'bg-rose-500': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Dibatalkan'
                                            }"
                                        ></span>
                                        <span x-text="trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}'">{{ $statusValue }}</span>
                                    </span>

                                    @if ($transaction->estimated_completed_at)
                                        <div class="mt-1 flex items-center gap-1 whitespace-nowrap text-xs">
                                            <x-lucide-clock class="size-3.5 shrink-0 {{ $isOverdue ? 'text-rose-500' : 'text-slate-500' }}" aria-hidden="true" />
                                            @if ($isOverdue)
                                                <span class="font-mono font-bold tabular-nums text-rose-600">
                                                    Terlambat ({{ $transaction->estimated_completed_at->format('d/m H:i') }})
                                                </span>
                                            @else
                                                <span class="font-mono tabular-nums text-slate-500">
                                                    Est: {{ $transaction->estimated_completed_at->format('d M, H:i') }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif

                                    @if ($transaction->isStorageOverdue(14))
                                        <div class="mt-1">
                                            <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-md border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-xs font-bold text-amber-800" title="Cucian sudah selesai lebih dari 14 hari di rak penyimpanan">
                                                <x-lucide-clock class="size-3 text-amber-600" aria-hidden="true" />
                                                <span>Lewat Simpan ({{ (int) $transaction->updated_at?->diffInDays(now()) }} hr)</span>
                                            </span>
                                        </div>
                                    @endif
                                </td>

                                {{-- Edit & Aksi --}}
                                <td class="whitespace-nowrap py-3.5 pl-3 pr-4 text-right" @click.stop>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            @click="openDrawer({{ $transaction->id }})"
                                            class="inline-flex size-8 pointer-coarse:size-11 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-brand-500 hover:bg-brand-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                            title="Buka panel kelola transaksi"
                                            aria-label="Kelola transaksi {{ $transaction->transaction_code }}"
                                        >
                                            <x-lucide-sliders-horizontal class="size-4" aria-hidden="true" />
                                        </button>
                                        <x-ui.button
                                            :href="route($routePrefix . '.transactions.print', $transaction)"
                                            variant="secondary"
                                            size="xs"
                                            target="_blank"
                                            rel="noopener"
                                            title="Cetak struk kasir"
                                            aria-label="Cetak struk {{ $transaction->transaction_code }}"
                                            class="px-2"
                                        >
                                            <x-lucide-printer class="size-3.5 text-slate-500" aria-hidden="true" />
                                            <span class="sr-only">Cetak</span>
                                        </x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center">
                                    <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                                        <x-lucide-receipt class="size-6" aria-hidden="true" />
                                    </div>
                                    <p class="mt-3 text-sm font-bold text-slate-800">Tidak ada transaksi ditemukan</p>
                                    <p class="mt-1 text-sm text-slate-500">
                                        @if ($hasFilters)
                                            Coba ubah kata kunci atau bersihkan filter pencarian.
                                        @else
                                            Transaksi baru akan muncul di sini setelah kasir menyimpan nota.
                                        @endif
                                    </p>
                                    @if ($hasFilters)
                                        <div class="mt-4">
                                            <x-ui.button :href="route($routePrefix . '.transactions.index')" variant="secondary" size="sm">
                                                Bersihkan Filter
                                            </x-ui.button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Kartu Mobile & Tablet (<xl) --}}
            <div class="divide-y divide-slate-100 xl:hidden">
                @forelse ($transactions as $transaction)
                    @php
                        $totalWeight = $transaction->details->sum('weight');
                        $firstService = $transaction->details->first()?->service?->name ?? 'Layanan Laundry';
                        $itemCount = $transaction->details->count();
                        $statusValue = $transaction->status instanceof \App\Enums\TransactionStatus ? $transaction->status->value : (string) $transaction->status;
                        $paymentStatusValue = $transaction->payment_status instanceof \App\Enums\PaymentStatus ? $transaction->payment_status->value : (string) $transaction->payment_status;
                        $isOverdue = $transaction->estimated_completed_at
                            && $transaction->estimated_completed_at->isPast()
                            && !in_array($statusValue, ['Selesai', 'Diambil', 'Dibatalkan']);
                    @endphp
                    <div
                        class="space-y-3 p-4 transition-colors hover:bg-brand-50/30 sm:p-5 cursor-pointer"
                        @click="openDrawer({{ $transaction->id }})"
                    >
                        {{-- Baris 1: Kode & Status Cucian Dinamis --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <button
                                    type="button"
                                    @click.stop="openDrawer({{ $transaction->id }})"
                                    class="rounded text-left font-mono text-sm font-bold tracking-tight text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                >
                                    {{ $transaction->transaction_code }}
                                </button>
                                <p class="mt-0.5 font-mono text-xs tabular-nums text-slate-500">
                                    {{ $transaction->created_at?->format('d M Y, H:i') }}
                                </p>
                            </div>
                            <span
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                                :class="{
                                    'bg-sky-50 text-sky-700 ring-sky-600/20': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Diterima',
                                    'bg-amber-50 text-amber-800 ring-amber-600/25': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Diproses',
                                    'bg-emerald-50 text-emerald-700 ring-emerald-600/20': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Selesai',
                                    'bg-slate-100 text-slate-700 ring-slate-400/20': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Diambil',
                                    'bg-rose-50 text-rose-700 ring-rose-600/20': (trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}') === 'Dibatalkan'
                                }"
                                x-text="trxMap[{{ $transaction->id }}]?.status ?? '{{ $statusValue }}'"
                            >{{ $statusValue }}</span>
                        </div>

                        {{-- Baris 2: Pelanggan & Layanan --}}
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/80 p-3 text-sm">
                            <div class="flex items-center justify-between gap-2 font-bold text-slate-800">
                                <span class="min-w-0 truncate">{{ $transaction->customer?->name ?? 'Pelanggan umum' }}</span>
                                <span class="shrink-0 font-mono text-xs font-normal tabular-nums text-slate-500">{{ $transaction->customer?->phone ?? '-' }}</span>
                            </div>
                            <div class="mt-1.5 flex items-center justify-between gap-2 text-xs text-slate-600 sm:text-sm">
                                <span class="min-w-0 truncate font-medium">
                                    {{ $firstService }}@if ($itemCount > 1) (+{{ $itemCount - 1 }})@endif
                                </span>
                                <span class="shrink-0 font-mono font-bold tabular-nums text-slate-800">{{ number_format((float) $totalWeight, 2, ',', '.') }} kg</span>
                            </div>
                        </div>

                        {{-- Baris 3: Estimasi Waktu & Peringatan Rak Simpan --}}
                        @if ($transaction->estimated_completed_at || $transaction->isStorageOverdue(14))
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                @if ($transaction->estimated_completed_at)
                                    <div class="flex items-center gap-1.5">
                                        <x-lucide-clock class="size-3.5 shrink-0 {{ $isOverdue ? 'text-rose-500' : 'text-slate-500' }}" aria-hidden="true" />
                                        @if ($isOverdue)
                                            <span class="font-mono font-bold tabular-nums text-rose-600">
                                                Terlambat ({{ $transaction->estimated_completed_at->format('d/m H:i') }})
                                            </span>
                                        @else
                                            <span class="font-mono tabular-nums text-slate-500">
                                                Est: {{ $transaction->estimated_completed_at->format('d M Y, H:i') }}
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                @if ($transaction->isStorageOverdue(14))
                                    <span class="inline-flex items-center gap-1 rounded-md border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-xs font-bold text-amber-800">
                                        <x-lucide-clock class="size-3 text-amber-600" aria-hidden="true" />
                                        <span>Lewat Simpan ({{ (int) $transaction->updated_at?->diffInDays(now()) }} hr)</span>
                                    </span>
                                @endif
                            </div>
                        @endif

                        {{-- Baris 4: Total & Tombol Aksi --}}
                        <div class="flex items-center justify-between gap-2 border-t border-slate-100 pt-3 sm:gap-3" @click.stop>
                            <div class="min-w-0 flex-1">
                                <x-ui.money :value="$transaction->total_amount" class="font-mono text-sm font-bold tabular-nums text-slate-900" />
                                <div class="mt-1 flex flex-col items-start gap-1 sm:flex-row sm:flex-wrap sm:items-center sm:gap-1.5">
                                    <span
                                        class="inline-flex shrink-0 items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset"
                                        :class="{
                                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20': (trxMap[{{ $transaction->id }}]?.payment_status ?? '{{ $paymentStatusValue }}') === 'Lunas',
                                            'bg-amber-50 text-amber-800 ring-amber-600/25': ['DP', 'Perlu Refund'].includes(trxMap[{{ $transaction->id }}]?.payment_status ?? '{{ $paymentStatusValue }}'),
                                            'bg-slate-100 text-slate-700 ring-slate-500/20': (trxMap[{{ $transaction->id }}]?.payment_status ?? '{{ $paymentStatusValue }}') === 'Dibatalkan',
                                            'bg-rose-50 text-rose-700 ring-rose-600/20': (trxMap[{{ $transaction->id }}]?.payment_status ?? '{{ $paymentStatusValue }}') === 'Belum Bayar'
                                        }"
                                        x-text="trxMap[{{ $transaction->id }}]?.payment_status ?? '{{ $paymentStatusValue }}'"
                                    >{{ $paymentStatusValue }}</span>
                                    <template x-if="(trxMap[{{ $transaction->id }}]?.remaining_amount ?? {{ (float) $transaction->remaining_amount }}) > 0">
                                        <span class="whitespace-nowrap font-mono text-xs font-bold tabular-nums text-rose-600">
                                            Sisa: <span x-text="trxMap[{{ $transaction->id }}]?.remaining_formatted ?? 'Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}'">Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}</span>
                                        </span>
                                    </template>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                                <button
                                    type="button"
                                    @click="openDrawer({{ $transaction->id }})"
                                    class="inline-flex min-h-10 pointer-coarse:min-h-11 items-center gap-1.5 whitespace-nowrap rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:px-3 cursor-pointer"
                                >
                                    <x-lucide-sliders-horizontal class="size-3.5 shrink-0" aria-hidden="true" />
                                    <span>Panel</span>
                                </button>
                                <x-ui.button
                                    :href="route($routePrefix . '.transactions.print', $transaction)"
                                    variant="secondary"
                                    size="sm"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="Cetak struk {{ $transaction->transaction_code }}"
                                    class="min-h-10 pointer-coarse:min-h-11 whitespace-nowrap px-2.5 text-xs sm:px-3"
                                >
                                    <x-lucide-printer class="size-3.5 shrink-0 text-slate-500" aria-hidden="true" />
                                    <span>Cetak</span>
                                </x-ui.button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-10 text-center">
                        <div class="mx-auto flex size-10 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                            <x-lucide-receipt class="size-5" aria-hidden="true" />
                        </div>
                        <p class="mt-2.5 text-sm font-bold text-slate-800">Belum ada transaksi</p>
                        <p class="mt-1 text-sm text-slate-500">
                            @if ($hasFilters)
                                Coba ubah kata kunci atau bersihkan filter pencarian.
                            @else
                                Transaksi baru akan muncul di sini setelah kasir menyimpan nota.
                            @endif
                        </p>
                        @if ($hasFilters)
                            <div class="mt-4">
                                <x-ui.button :href="route($routePrefix . '.transactions.index')" variant="secondary" size="sm">
                                    Bersihkan Filter
                                </x-ui.button>
                            </div>
                        @endif
                    </div>
                @endforelse
            </div>

            {{-- Paginasi --}}
            @if ($transactions->hasPages())
                <div class="border-t border-slate-100 bg-slate-50/50 px-4 py-3.5 sm:px-5">
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
        {{-- Slide-Over Sheet Drawer: Impeccable Operate Inspector --}}
        <x-ui.sheet show="isDrawerOpen" name="transaction-detail" maxWidth="xl">
            <x-slot:header>
                <div class="flex w-full min-w-0 items-center justify-between gap-3 pr-1">
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <span id="transaction-detail-title" class="truncate font-mono text-base font-bold tracking-tight text-slate-900" x-text="selectedTrx?.code"></span>
                            <button
                                type="button"
                                @click="copyCode(selectedTrx?.code)"
                                class="inline-flex size-8 pointer-coarse:size-11 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                :title="copied ? 'Tersalin' : 'Salin kode nota'"
                                aria-label="Salin kode nota"
                            >
                                <x-lucide-copy x-show="!copied" class="size-3.5" aria-hidden="true" />
                                <x-lucide-check x-show="copied" x-cloak class="size-3.5 text-emerald-600" aria-hidden="true" />
                            </button>
                            <span class="sr-only" role="status" aria-live="polite" x-text="copied ? 'Kode nota disalin ke papan klip.' : ''"></span>
                        </div>
                        <p class="mt-0.5 font-mono text-xs text-slate-500" x-text="'Dibuat: ' + (selectedTrx?.created_at || '-')"></p>
                    </div>

                    <div class="shrink-0 text-right">
                        <p class="font-mono text-base font-bold tracking-tight tabular-nums text-slate-900" x-text="selectedTrx?.total_formatted"></p>
                        <div class="mt-0.5 flex items-center justify-end">
                            <span
                                class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset"
                                :class="{
                                    'bg-emerald-50 text-emerald-700 ring-emerald-600/20': selectedTrx?.payment_status === 'Lunas',
                                    'bg-amber-50 text-amber-800 ring-amber-600/25': ['DP', 'Perlu Refund'].includes(selectedTrx?.payment_status),
                                    'bg-slate-100 text-slate-700 ring-slate-500/20': selectedTrx?.payment_status === 'Dibatalkan',
                                    'bg-rose-50 text-rose-700 ring-rose-600/20': selectedTrx?.payment_status === 'Belum Bayar'
                                }"
                                x-text="selectedTrx?.payment_status"
                            ></span>
                        </div>
                    </div>
                </div>
            </x-slot:header>

            <div class="space-y-5">

                {{-- 1. ACTION & LIFECYCLE STEPPER --}}
                <template x-if="selectedTrx?.status !== 'Dibatalkan'">
                    <div class="space-y-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                        {{-- Visual Mini Progress Stepper --}}
                        <div class="relative px-1 pt-1 sm:px-2">
                            {{-- Connecting track --}}
                            <div class="absolute left-7 right-7 top-4.5 z-0 h-1 rounded-full bg-slate-200 sm:left-8 sm:right-8" aria-hidden="true">
                                <div
                                    class="h-full rounded-full bg-brand-600 transition-all duration-500 ease-out"
                                    :style="'width: ' + (Math.max(0, Math.min(3, rank(selectedTrx?.status) - 1)) / 3 * 100) + '%'"
                                ></div>
                            </div>

                            {{-- 4 Step Nodes --}}
                            <ol aria-label="Tahapan status cucian" class="relative z-10 flex items-center justify-between">
                                @foreach([
                                    ['key' => 'Diterima', 'num' => 1, 'label' => 'Diterima'],
                                    ['key' => 'Diproses', 'num' => 2, 'label' => 'Diproses'],
                                    ['key' => 'Selesai', 'num' => 3, 'label' => 'Siap Ambil'],
                                    ['key' => 'Diambil', 'num' => 4, 'label' => 'Diambil'],
                                ] as $st)
                                    <li class="flex flex-col items-center text-center" :aria-current="selectedTrx?.status === '{{ $st['key'] }}' ? 'step' : null">
                                        <div
                                            class="flex size-7 items-center justify-center rounded-full text-xs font-bold transition-colors duration-300 sm:size-8 sm:text-sm"
                                            :class="{
                                                'bg-brand-600 text-white ring-4 ring-brand-100': selectedTrx?.status === '{{ $st['key'] }}',
                                                'bg-brand-700 text-white': rank(selectedTrx?.status) > {{ $st['num'] }},
                                                'border-2 border-slate-200 bg-white text-slate-500': rank(selectedTrx?.status) < {{ $st['num'] }}
                                            }"
                                        >
                                            <template x-if="rank(selectedTrx?.status) > {{ $st['num'] }}">
                                                <x-lucide-check class="size-3.5 stroke-[2.5]" aria-hidden="true" />
                                            </template>
                                            <template x-if="rank(selectedTrx?.status) <= {{ $st['num'] }}">
                                                <span>{{ $st['num'] }}</span>
                                            </template>
                                        </div>
                                        <span
                                            class="mt-1.5 text-xs leading-tight tracking-tight transition-colors"
                                            :class="{
                                                'font-extrabold text-brand-900': selectedTrx?.status === '{{ $st['key'] }}',
                                                'font-medium text-slate-700': rank(selectedTrx?.status) > {{ $st['num'] }},
                                                'font-normal text-slate-500': rank(selectedTrx?.status) < {{ $st['num'] }}
                                            }"
                                        >{{ $st['label'] }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>

                        {{-- Peringatan Cucian Lewat Batas Simpan 14 Hari --}}
                        <template x-if="selectedTrx?.is_storage_overdue">
                            <div class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50/90 p-3 text-sm text-amber-950">
                                <div class="flex min-w-0 flex-1 items-start gap-2">
                                    <x-lucide-clock class="mt-0.5 size-4 shrink-0 text-amber-600" aria-hidden="true" />
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-amber-950">Lewat Batas Simpan (<span x-text="selectedTrx?.days_in_storage"></span> hari di rak)</p>
                                        <p class="mt-0.5 text-xs text-amber-800">Cucian sudah selesai lebih dari 14 hari namun belum diambil pelanggan.</p>
                                    </div>
                                </div>
                                <template x-if="selectedTrx?.wa_reminder_url">
                                    <a
                                        :href="selectedTrx?.wa_reminder_url"
                                        target="_blank"
                                        rel="noopener"
                                        class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 cursor-pointer"
                                        title="Kirim pesan pengingat WhatsApp ke pelanggan"
                                    >
                                        <x-lucide-message-circle class="size-3.5" aria-hidden="true" />
                                        <span>Kirim WA</span>
                                    </a>
                                </template>
                            </div>
                        </template>

                        {{-- Primary 1-Click Operational Action --}}
                        <div class="pt-1">
                            {{-- Diterima -> Mulai Cuci --}}
                            <template x-if="selectedTrx?.status === 'Diterima'">
                                <button
                                    type="button"
                                    @click="advanceStatus('Diproses')"
                                    :disabled="isSubmitting"
                                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-50 cursor-pointer"
                                >
                                    <template x-if="isSubmitting">
                                        <x-lucide-loader-2 class="size-4 animate-spin text-white" aria-hidden="true" />
                                    </template>
                                    <template x-if="!isSubmitting">
                                        <x-lucide-play class="size-4 fill-white text-white" aria-hidden="true" />
                                    </template>
                                    <span>Mulai Proses Cuci (Pindahkan ke Diproses)</span>
                                </button>
                            </template>

                            {{-- Diproses -> Selesaikan Cucian --}}
                            <template x-if="selectedTrx?.status === 'Diproses'">
                                <button
                                    type="button"
                                    @click="advanceStatus('Selesai')"
                                    :disabled="isSubmitting"
                                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-50 cursor-pointer"
                                >
                                    <template x-if="isSubmitting">
                                        <x-lucide-loader-2 class="size-4 animate-spin text-white" aria-hidden="true" />
                                    </template>
                                    <template x-if="!isSubmitting">
                                        <x-lucide-check-circle-2 class="size-4 text-white" aria-hidden="true" />
                                    </template>
                                    <span>Selesaikan Cucian (Tandai Siap Diambil)</span>
                                </button>
                            </template>

                            {{-- Selesai -> Serahkan ke Pelanggan --}}
                            <template x-if="selectedTrx?.status === 'Selesai'">
                                <div>
                                    <template x-if="(selectedTrx?.remaining_amount || 0) <= 0">
                                        <button
                                            type="button"
                                            @click="advanceStatus('Diambil')"
                                            :disabled="isSubmitting"
                                            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:opacity-50 cursor-pointer"
                                        >
                                            <template x-if="isSubmitting">
                                                <x-lucide-loader-2 class="size-4 animate-spin text-white" aria-hidden="true" />
                                            </template>
                                            <template x-if="!isSubmitting">
                                                <x-lucide-package-check class="size-4 text-white" aria-hidden="true" />
                                            </template>
                                            <span>Serahkan Cucian ke Pelanggan (Lunas)</span>
                                        </button>
                                    </template>

                                    <template x-if="(selectedTrx?.remaining_amount || 0) > 0">
                                        <div class="flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50/90 p-3 text-sm text-amber-900">
                                            <x-lucide-alert-triangle class="mt-0.5 size-4 shrink-0 text-amber-600" aria-hidden="true" />
                                            <div class="min-w-0 flex-1">
                                                <p class="text-sm font-bold text-amber-950">Menunggu Pelunasan Tagihan</p>
                                                <p class="mt-0.5 text-xs text-amber-800">Cucian telah selesai, namun belum dapat diserahkan sebelum sisa tagihan lunas.</p>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            {{-- Diambil (Final) --}}
                            <template x-if="selectedTrx?.status === 'Diambil'">
                                <div class="flex items-center gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50/80 p-3 text-sm text-emerald-900">
                                    <x-lucide-check-circle-2 class="size-4 shrink-0 text-emerald-600" aria-hidden="true" />
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold text-emerald-950">Cucian Telah Diambil &amp; Selesai</p>
                                        <p class="mt-0.5 text-xs text-emerald-800">Status transaksi sudah tuntas dan terkunci permanen.</p>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Koreksi Mundur / Batal (Progressive disclosure) --}}
                        <template x-if="!isTerminal()">
                            <div class="border-t border-slate-200/80 pt-2">
                                <button
                                    type="button"
                                    @click="showAdvancedStatus = !showAdvancedStatus"
                                    :aria-expanded="showAdvancedStatus.toString()"
                                    class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1.5 rounded-lg px-1.5 text-xs font-semibold text-slate-600 transition hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                >
                                    <x-lucide-history class="size-3.5" aria-hidden="true" />
                                    <span x-text="showAdvancedStatus ? 'Tutup koreksi status manual' : 'Koreksi status mundur atau batalkan nota...'"></span>
                                </button>

                                <div x-show="showAdvancedStatus" x-cloak class="mt-2.5 space-y-3 rounded-xl border border-slate-200 bg-white p-3">
                                    <fieldset>
                                        <legend class="sr-only">Pilih status transaksi manual</legend>
                                        <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-3">
                                            @foreach (['Diterima', 'Diproses', 'Selesai', 'Diambil', 'Dibatalkan'] as $stOption)
                                                <label class="relative block" :class="canSelectStatus('{{ $stOption }}') ? 'cursor-pointer' : 'cursor-not-allowed opacity-50'">
                                                    <input
                                                        type="radio"
                                                        name="advanced_status"
                                                        value="{{ $stOption }}"
                                                        x-model="newStatus"
                                                        :disabled="!canSelectStatus('{{ $stOption }}')"
                                                        class="peer sr-only"
                                                    >
                                                    <div
                                                        class="flex min-h-10 pointer-coarse:min-h-11 items-center justify-center rounded-lg border px-2 py-1.5 text-center text-xs font-semibold transition peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600 sm:text-sm"
                                                        :class="{
                                                            'border-brand-600 bg-brand-50 text-brand-800 ring-1 ring-brand-400': newStatus === '{{ $stOption }}' && '{{ $stOption }}' !== 'Dibatalkan',
                                                            'border-rose-600 bg-rose-50 text-rose-800 ring-1 ring-rose-400': newStatus === '{{ $stOption }}' && '{{ $stOption }}' === 'Dibatalkan',
                                                            'border-slate-200 bg-white text-slate-700 hover:bg-slate-50': newStatus !== '{{ $stOption }}' && canSelectStatus('{{ $stOption }}'),
                                                            'border-slate-200 bg-slate-100 text-slate-500': !canSelectStatus('{{ $stOption }}')
                                                        }"
                                                    >
                                                        <span>{{ $stOption }}</span>
                                                    </div>
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>

                                    <div x-show="isRollback(newStatus)" x-cloak role="alert" class="rounded-lg border border-amber-200 bg-amber-50 p-2.5 text-xs text-amber-800">
                                        Wajib isi memo di bawah sebagai alasan koreksi status mundur.
                                    </div>

                                    <div x-show="newStatus === 'Dibatalkan'" x-cloak role="alert" class="rounded-lg border border-rose-200 bg-rose-50 p-2.5 text-xs text-rose-800">
                                        Wajib isi memo di bawah sebagai alasan pembatalan permanen.
                                    </div>

                                    <button
                                        type="button"
                                        @click="advanceStatus(newStatus)"
                                        :disabled="!canSubmitStatus() || isSubmitting"
                                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-50"
                                        :class="canSubmitStatus()
                                            ? (newStatus === 'Dibatalkan' ? 'bg-rose-600 text-white hover:bg-rose-700 cursor-pointer' : 'bg-slate-900 text-white hover:bg-slate-800 cursor-pointer')
                                            : 'bg-slate-200 text-slate-500 cursor-not-allowed'"
                                    >
                                        <span x-show="newStatus === 'Dibatalkan'">Konfirmasi Batalkan Nota</span>
                                        <span x-show="newStatus !== 'Dibatalkan'">Terapkan Status Terpilih</span>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Banner Khusus Transaksi Dibatalkan --}}
                <template x-if="selectedTrx?.status === 'Dibatalkan'">
                    <div class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50/80 p-4 text-sm text-rose-900">
                        <x-lucide-ban class="mt-0.5 size-5 shrink-0 text-rose-600" aria-hidden="true" />
                        <div class="min-w-0 flex-1 space-y-1">
                            <p class="text-sm font-bold text-rose-950">Transaksi Dibatalkan</p>
                            <p class="text-sm text-rose-800">Nota transaksi ini telah dibatalkan permanen dan tidak dapat diproses lagi.</p>
                            <template x-if="selectedTrx?.notes">
                                <p class="mt-1.5 rounded-lg border border-rose-200/60 bg-white/70 p-2 font-mono text-xs text-rose-700" x-text="'Alasan: ' + selectedTrx?.notes"></p>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- 2. CUSTOMER & ORDER QUICK OVERVIEW --}}
                <div class="space-y-3.5 rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-xl border border-brand-200/60 bg-brand-50 font-mono text-sm font-bold text-brand-700" x-text="selectedTrx?.initials || 'P'"></div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-slate-900" x-text="selectedTrx?.customer_name"></p>
                                <p class="mt-0.5 truncate text-xs text-slate-500" x-text="selectedTrx?.customer_address !== '-' ? selectedTrx?.customer_address : 'Alamat belum diatur'"></p>
                            </div>
                        </div>

                        <template x-if="selectedTrx?.whatsapp_share_url">
                            <a
                                :href="selectedTrx?.whatsapp_share_url"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50/70 px-2.5 py-1 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 cursor-pointer"
                                title="Kirim nota via WhatsApp"
                            >
                                <x-lucide-message-circle class="size-3.5 text-emerald-600" aria-hidden="true" />
                                <span class="font-mono tabular-nums" x-text="selectedTrx?.customer_phone"></span>
                            </a>
                        </template>
                        <template x-if="!selectedTrx?.whatsapp_share_url && selectedTrx?.customer_phone && selectedTrx?.customer_phone !== '-'">
                            <span class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 font-mono text-xs font-semibold tabular-nums text-slate-600">
                                <span x-text="selectedTrx?.customer_phone"></span>
                            </span>
                        </template>
                    </div>

                    {{-- Quick Operational Specs --}}
                    <div class="grid grid-cols-2 gap-2.5 border-t border-slate-100 pt-3 text-sm">
                        <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-2.5">
                            <span class="block text-xs font-medium text-slate-500">Total Bobot Cucian</span>
                            <span class="mt-0.5 block font-mono text-sm font-bold tabular-nums text-slate-900" x-text="selectedTrx?.total_weight + ' kg'"></span>
                        </div>
                        <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-2.5">
                            <span class="block text-xs font-medium text-slate-500">Estimasi Selesai</span>
                            <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                <span class="font-mono text-xs font-bold tabular-nums text-slate-900" x-text="selectedTrx?.estimated_at || '-'"></span>
                                <template x-if="selectedTrx?.is_overdue">
                                    <span class="inline-flex items-center rounded bg-rose-100 px-1.5 py-0.5 text-xs font-bold text-rose-700">Lewat</span>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 3. FINANCIAL & PAYMENT PROCESSING HUB --}}
                <div class="space-y-3.5 rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-bold tracking-tight text-slate-900">Status Pembayaran</span>
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
                            :class="{
                                'bg-emerald-50 text-emerald-700 ring-emerald-600/20': selectedTrx?.payment_status === 'Lunas',
                                'bg-amber-50 text-amber-800 ring-amber-600/25': ['DP', 'Perlu Refund'].includes(selectedTrx?.payment_status),
                                'bg-slate-100 text-slate-700 ring-slate-500/20': selectedTrx?.payment_status === 'Dibatalkan',
                                'bg-rose-50 text-rose-700 ring-rose-600/20': selectedTrx?.payment_status === 'Belum Bayar'
                            }"
                            x-text="selectedTrx?.payment_status"
                        ></span>
                    </div>

                    {{-- Financial Breakdown Snapshot --}}
                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                        <div class="col-span-2 rounded-xl border border-slate-100 bg-slate-50/80 p-2.5 sm:col-span-1">
                            <span class="block text-xs font-medium text-slate-500">Total Biaya</span>
                            <span class="mt-1 block font-mono text-base font-bold tabular-nums text-slate-900 sm:text-lg" x-text="selectedTrx?.total_formatted"></span>
                        </div>
                        <div class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-2.5">
                            <span class="block text-xs font-medium text-emerald-700">Terbayar</span>
                            <span class="mt-1 block font-mono text-base font-bold tabular-nums text-emerald-700 sm:text-lg" x-text="selectedTrx?.paid_formatted"></span>
                        </div>
                        <div class="rounded-xl border p-2.5"
                             :class="(selectedTrx?.remaining_amount || 0) > 0 ? 'border-rose-100 bg-rose-50/60' : 'border-slate-100 bg-slate-50/80'">
                            <span class="block text-xs font-medium" :class="(selectedTrx?.remaining_amount || 0) > 0 ? 'font-bold text-rose-700' : 'text-slate-500'">Sisa Tagihan</span>
                            <span class="mt-1 block font-mono text-base font-bold tabular-nums sm:text-lg"
                                  :class="(selectedTrx?.remaining_amount || 0) > 0 ? 'text-rose-700' : 'text-slate-900'"
                                  x-text="selectedTrx?.remaining_formatted"></span>
                        </div>
                    </div>

                    {{-- 1-Click Pelunasan Tagihan (Jika masih ada sisa) --}}
                    <template x-if="(selectedTrx?.remaining_amount || 0) > 0 && !isTerminal()">
                        <div class="space-y-2.5 border-t border-slate-100 pt-3">
                            <button
                                type="button"
                                @click="quickPayExact()"
                                :disabled="isSubmitting"
                                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-50 cursor-pointer"
                            >
                                <template x-if="isSubmitting">
                                    <x-lucide-loader-2 class="size-4 animate-spin text-white" aria-hidden="true" />
                                </template>
                                <template x-if="!isSubmitting">
                                    <x-lucide-banknote class="size-4 text-emerald-400" aria-hidden="true" />
                                </template>
                                <span>Pelunasan Tunai Cepat: <span class="font-mono font-bold tabular-nums" x-text="selectedTrx?.remaining_formatted"></span></span>
                            </button>

                            <div class="text-center">
                                <button
                                    type="button"
                                    @click="showCustomPay = !showCustomPay"
                                    :aria-expanded="showCustomPay.toString()"
                                    class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1.5 rounded-lg px-2 text-xs font-semibold text-slate-600 transition hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                >
                                    <x-lucide-sliders-horizontal class="size-3.5" aria-hidden="true" />
                                    <span x-text="showCustomPay ? 'Tutup opsi pembayaran lain' : 'Opsi bayar lain (Transfer, QRIS, Cicil)...'"></span>
                                </button>
                            </div>

                            {{-- Form Bayar Kustom --}}
                            <div x-show="showCustomPay" x-cloak class="space-y-3 border-t border-slate-100 pt-3">
                                <fieldset>
                                    <legend class="mb-1.5 block text-xs font-bold text-slate-700 sm:text-sm">Metode Bayar</legend>
                                    <div class="grid grid-cols-3 gap-1.5">
                                        @foreach (['Tunai', 'Transfer', 'QRIS'] as $pm)
                                            <label class="block cursor-pointer">
                                                <input type="radio" name="custom_pay_method" value="{{ $pm }}" x-model="payMethod" class="peer sr-only">
                                                <div class="flex min-h-10 pointer-coarse:min-h-11 items-center justify-center rounded-lg border py-1.5 text-center text-xs font-semibold transition peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600 sm:text-sm"
                                                    :class="payMethod === '{{ $pm }}' ? 'border-brand-700 bg-brand-700 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'">
                                                    {{ $pm }}
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>

                                <div>
                                    <label for="drawer-pay-amount" class="mb-1 block text-xs font-bold text-slate-700 sm:text-sm">Nominal (Rp)</label>
                                    <input
                                        id="drawer-pay-amount"
                                        type="number"
                                        inputmode="numeric"
                                        x-model="payAmount"
                                        min="1"
                                        :max="selectedTrx?.remaining_amount"
                                        class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 font-mono text-base font-semibold tabular-nums text-slate-900 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                    >
                                </div>

                                <template x-if="payMethod === 'Tunai'">
                                    <div class="space-y-2 pt-0.5">
                                        <div>
                                            <label for="drawer-cash-received" class="mb-1 block text-xs font-bold text-slate-700 sm:text-sm">Uang Diterima (Rp)</label>
                                            <input
                                                id="drawer-cash-received"
                                                type="number"
                                                inputmode="numeric"
                                                x-model="cashReceived"
                                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 font-mono text-base font-semibold tabular-nums text-slate-900 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                            >
                                        </div>
                                        <div class="flex items-center justify-between rounded-xl border border-slate-200/80 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-600">
                                            <span>Kembalian:</span>
                                            <span class="font-mono font-bold tabular-nums text-emerald-700" x-text="'Rp ' + Number(changeAmount).toLocaleString('id-ID')"></span>
                                        </div>
                                    </div>
                                </template>

                                <button
                                    type="button"
                                    @click="submitCustomPayment()"
                                    :disabled="isSubmitting"
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-50 cursor-pointer"
                                >
                                    <span x-show="isSubmitting" class="inline-flex items-center gap-1.5">
                                        <x-lucide-loader-2 class="size-4 animate-spin" aria-hidden="true" />
                                        <span>Menyimpan...</span>
                                    </span>
                                    <span x-show="!isSubmitting">Simpan Pembayaran</span>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- 4. MEMO / CATATAN KHUSUS CUCIAN --}}
                <div class="space-y-2.5 rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="drawer-status-notes" class="flex items-center gap-1.5 text-sm font-bold tracking-tight text-slate-900">
                            <x-lucide-sticky-note class="size-4 text-slate-500" aria-hidden="true" />
                            <span>Memo Catatan Cucian</span>
                        </label>
                        <button
                            type="button"
                            @click="saveNotes()"
                            :disabled="isSubmitting"
                            class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 transition hover:bg-brand-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:opacity-50 cursor-pointer"
                        >
                            <x-lucide-check class="size-3.5" aria-hidden="true" />
                            <span>Simpan Memo</span>
                            <span class="hidden font-mono text-xs text-brand-700 lg:inline">(Ctrl+Enter)</span>
                        </button>
                    </div>
                    <textarea
                        id="drawer-status-notes"
                        x-model="statusNotes"
                        @keydown.ctrl.enter.prevent="if ($event.isComposing || $event.keyCode === 229) return; saveNotes()"
                        @keydown.meta.enter.prevent="if ($event.isComposing || $event.keyCode === 229) return; saveNotes()"
                        rows="2"
                        class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/50 p-3 text-base text-slate-900 placeholder:text-slate-500 transition focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                        placeholder="Contoh: Pakaian luntur dipisah, rak B-04, noda minyak di kerah..."
                    ></textarea>
                </div>

                {{-- 5. SEGMENTED TABS (Item Layanan vs Riwayat Pembayaran) --}}
                <div class="space-y-3.5 rounded-2xl border border-slate-200 bg-white p-4">
                    <x-ui.tabs variant="segmented" class="grid w-full grid-cols-2">
                        <x-ui.tab name="items" model="detailTab" icon="package" class="justify-center">
                            <span>Item (<span x-text="selectedTrx?.items?.length || 0"></span>)</span>
                        </x-ui.tab>
                        <x-ui.tab name="payments" model="detailTab" icon="credit-card" class="justify-center">
                            <span>Bayar (<span x-text="selectedTrx?.payments?.length || 0"></span>)</span>
                        </x-ui.tab>
                    </x-ui.tabs>

                    {{-- Item list --}}
                    <div x-show="detailTab === 'items'" class="divide-y divide-slate-100">
                        <template x-for="(item, idx) in selectedTrx?.items" :key="idx">
                            <div class="py-2.5 text-sm first:pt-1 last:pb-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="min-w-0 truncate font-semibold text-slate-900" x-text="item.service"></p>
                                    <p class="shrink-0 font-mono font-bold tabular-nums text-slate-900" x-text="item.subtotal_formatted"></p>
                                </div>
                                <div class="mt-0.5 flex flex-wrap items-center justify-between gap-2">
                                    <p class="font-mono text-xs tabular-nums text-slate-500" x-text="item.weight + ' ' + (item.unit || 'kg') + (item.price_formatted ? ' · ' + item.price_formatted + '/' + (item.unit || 'kg') : '')"></p>
                                    <template x-if="item.notes">
                                        <span class="inline-flex items-center gap-1 rounded border border-amber-200/60 bg-amber-50 px-1.5 py-0.5 text-xs font-medium text-amber-800">
                                            <x-lucide-tag class="size-3" aria-hidden="true" />
                                            <span x-text="item.notes"></span>
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </template>
                        <template x-if="!selectedTrx?.items || selectedTrx?.items.length === 0">
                            <p class="py-3 text-center text-sm italic text-slate-500">Tidak ada item layanan yang tercatat.</p>
                        </template>
                    </div>

                    {{-- Payment list --}}
                    <div x-show="detailTab === 'payments'" class="divide-y divide-slate-100">
                        <template x-for="(pay, pIdx) in selectedTrx?.payments" :key="pIdx">
                            <div class="flex items-center justify-between gap-2 py-2.5 text-sm first:pt-1 last:pb-1">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-block rounded-md border border-slate-200/80 bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-bold text-slate-700" x-text="pay.method"></span>
                                        <span class="font-mono text-xs tabular-nums text-slate-500" x-text="pay.created_at"></span>
                                    </div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="font-mono font-bold tabular-nums text-emerald-700" x-text="pay.amount_formatted"></p>
                                    <p class="text-xs font-medium text-slate-500" x-text="pay.status"></p>
                                </div>
                            </div>
                        </template>
                        <template x-if="!selectedTrx?.payments || selectedTrx?.payments.length === 0">
                            <div class="py-4 text-center">
                                <x-lucide-receipt class="mx-auto mb-1 size-5 text-slate-500" aria-hidden="true" />
                                <p class="text-sm italic text-slate-500">Belum ada riwayat pembayaran yang tercatat.</p>
                            </div>
                        </template>
                    </div>
                </div>

            </div>

            <x-slot:footer>
                <div class="flex w-full flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <a
                        :href="selectedTrx?.show_url"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl px-2 text-sm font-semibold text-brand-700 transition hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:justify-start"
                    >
                        <x-lucide-external-link class="size-4 shrink-0" aria-hidden="true" />
                        <span>Buka Detail Lengkap</span>
                    </a>

                    <div class="flex w-full items-center gap-2 sm:w-auto">
                        <button
                            type="button"
                            @click="closeDrawer()"
                            class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:flex-initial cursor-pointer"
                        >
                            <span>Tutup</span>
                            <kbd class="hidden rounded border border-slate-300/60 bg-slate-100 px-1 py-0.5 font-mono text-xs text-slate-600 lg:inline">ESC</kbd>
                        </button>
                        <a
                            :href="selectedTrx?.print_url"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 whitespace-nowrap rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:flex-initial"
                        >
                            <x-lucide-printer class="size-4 shrink-0" aria-hidden="true" />
                            <span>Cetak Struk</span>
                        </a>
                    </div>
                </div>
            </x-slot:footer>
        </x-ui.sheet>

        {{-- Toast Notifikasi Mengambang --}}
        <div
            x-cloak
            x-show="toast.show"
            role="status"
            aria-live="polite"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-3 scale-95"
            class="fixed inset-x-4 bottom-[calc(5rem+env(safe-area-inset-bottom))] z-50 my-0! flex items-center gap-2.5 rounded-xl border bg-white px-4 py-3 shadow-md ring-1 ring-slate-900/5 sm:inset-x-auto sm:right-6 sm:max-w-sm lg:bottom-6 print:hidden"
            :class="toast.type === 'error' ? 'border-rose-200 text-rose-900' : 'border-slate-200 text-slate-900'"
        >
            <template x-if="toast.type === 'success'">
                <x-lucide-check-circle-2 class="size-4 shrink-0 text-emerald-600" aria-hidden="true" />
            </template>
            <template x-if="toast.type === 'error'">
                <x-lucide-alert-circle class="size-4 shrink-0 text-rose-600" aria-hidden="true" />
            </template>
            <span class="text-sm font-semibold" x-text="toast.message"></span>
        </div>

        {{-- Floating Bulk Action Bar --}}
        <div
            x-cloak
            x-show="selectedIds.length > 0 && !isDrawerOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-4"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-4"
            class="pointer-events-none fixed inset-x-4 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-30 my-0! flex justify-center lg:left-64 lg:right-0 lg:bottom-6 print:hidden"
        >
            <div class="pointer-events-auto flex w-full max-w-lg items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 shadow-md ring-1 ring-slate-900/5 sm:w-fit sm:justify-start sm:gap-4">
                <div class="flex items-center gap-2">
                    <span class="flex size-6 items-center justify-center rounded-lg bg-brand-700 font-mono text-xs font-bold tabular-nums text-white" x-text="selectedIds.length"></span>
                    <span class="whitespace-nowrap text-sm font-semibold text-slate-700">nota dipilih</span>
                </div>
                <div class="h-4 w-px bg-slate-200" aria-hidden="true"></div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="selectedIds = []; selectAll = false;"
                        class="inline-flex min-h-10 pointer-coarse:min-h-11 items-center rounded-lg px-2.5 py-1 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="window.print()"
                        class="inline-flex min-h-10 pointer-coarse:min-h-11 items-center gap-1.5 whitespace-nowrap rounded-lg bg-slate-900 px-3 py-1.5 text-sm font-bold text-white transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                    >
                        <x-lucide-printer class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>Cetak Terpilih</span>
                    </button>
                </div>
            </div>
        </div>

    </div>

</x-layouts::app>
