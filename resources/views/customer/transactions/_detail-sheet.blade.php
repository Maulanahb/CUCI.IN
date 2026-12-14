{{-- Slide-over Sheet: Detail Transaksi Cucian (Dipakai bersama di Beranda & Riwayat Transaksi) --}}
@if ($selectedTransaction)
    @php
        $returnTo = $returnTo ?? 'transactions';
        $selPaid = $selectedTransaction->total_paid;
        $selRemaining = max(0.0, (float) $selectedTransaction->total_amount - $selPaid);
        $closeModalUrl = request()->fullUrlWithQuery(['selected' => null]);
        $latestPayment = $selectedTransaction->payments->whereIn('verification_status', \App\Models\Payment::PAID_STATUSES)->last();
        $selPendingAmount = $selectedTransaction->pending_verification_amount;
        $selSubmittable = $selectedTransaction->submittable_amount;
        $selCanUploadProof = ! $selectedTransaction->status->isTerminal() && $selSubmittable > 0;
        $proofErrorKeys = ['method', 'amount', 'proof_file'];
    @endphp

    <div
        x-data="{
            sheetOpen: true,
            selectedTrxCode: @js($selectedTransaction->transaction_code),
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
        x-init="$watch('sheetOpen', value => { if (! value && selectedTrxCode) window.location.href = @js($closeModalUrl); })"
    >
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
                        novalidate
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
                        @if ($returnTo === 'dashboard')
                            <input type="hidden" name="return_to" value="dashboard" />
                            @if (request()->integer('active_page') > 1)
                                <input type="hidden" name="return_active_page" value="{{ request()->integer('active_page') }}" />
                            @endif
                        @endif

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
    </div>
@endif
