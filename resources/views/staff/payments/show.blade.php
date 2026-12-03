@php
    $currentRoutePrefix = $routePrefix ?? (request()->routeIs('admin.*') ? 'admin' : 'staff');
    $transaction = $payment->transaction;
    $indexRoute = route("{$currentRoutePrefix}.payments.index");
    $transactionRoute = route("{$currentRoutePrefix}.transactions.show", $transaction);
    $verifyRoute = route("{$currentRoutePrefix}.payments.verify", $payment);

    $isPending = $payment->isPendingVerification();
    $remainingAmount = (float) $transaction->remaining_amount;
    $exceedsRemaining = $isPending && (float) $payment->amount > $remainingAmount;
    $proofUrl = $payment->proof_file ? route("{$currentRoutePrefix}.payments.proof", $payment) : null;
@endphp

<x-layouts::app title="Tinjau Bukti Pembayaran">
    <div
        class="space-y-6"
        x-data="{
            showReject: {{ $errors->has('verification_notes') ? 'true' : 'false' }},
            submitting: false,
            copied: false,
            copyCode(code) {
                if (!code) {
                    return;
                }
                navigator.clipboard?.writeText(code);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            },
            submitWithShortcut(event) {
                if (event.isComposing || this.submitting) {
                    return;
                }
                event.preventDefault();
                event.target.closest('form')?.requestSubmit();
            }
        }"
    >
        {{-- Breadcrumb & Header --}}
        <div>
            <nav aria-label="Breadcrumb" class="mb-2 text-xs font-medium text-slate-500">
                <ol class="flex flex-wrap items-center gap-1.5">
                    <li><span class="font-semibold text-brand-700">CUCI.IN</span></li>
                    <li aria-hidden="true">/</li>
                    <li>
                        <a
                            href="{{ $indexRoute }}"
                            class="rounded transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            Verifikasi Pembayaran
                        </a>
                    </li>
                    <li aria-hidden="true">/</li>
                    <li>
                        <span class="font-mono font-semibold text-slate-700" aria-current="page">{{ $transaction->transaction_code }}</span>
                    </li>
                </ol>
            </nav>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <a
                        href="{{ $indexRoute }}"
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        title="Kembali ke Verifikasi Pembayaran"
                        aria-label="Kembali ke Verifikasi Pembayaran"
                    >
                        <x-lucide-arrow-left class="size-4.5" aria-hidden="true" />
                    </a>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tinjau Pembayaran</h1>
                            <x-ui.verification-badge :status="$payment->verification_status" size="md" />
                        </div>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <span class="font-mono text-sm font-bold text-brand-700 sm:text-base">{{ $transaction->transaction_code }}</span>
                            <button
                                type="button"
                                @click="copyCode(@js($transaction->transaction_code))"
                                class="inline-flex min-h-8 pointer-coarse:min-h-11 items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 py-0.5 text-xs font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-slate-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                            >
                                <x-lucide-copy class="size-3 shrink-0" aria-hidden="true" />
                                <span x-text="copied ? 'Tersalin' : 'Salin kode'">Salin kode</span>
                            </button>
                            <span class="sr-only" role="status" aria-live="polite" x-text="copied ? 'Kode nota disalin ke papan klip.' : ''"></span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600 sm:text-sm">
                            Bukti {{ $payment->method }} dari <span class="font-semibold text-slate-800">{{ $transaction->customer?->name ?? 'Pelanggan' }}</span>
                            <span class="mx-1 text-slate-500" aria-hidden="true">&middot;</span>
                            diunggah {{ $payment->paid_at?->format('d M Y, H:i') ?? '-' }}
                        </p>
                    </div>
                </div>

                <div class="flex w-full items-center gap-2 sm:w-auto">
                    <x-ui.button :href="$transactionRoute" variant="secondary" size="md" class="flex-1 whitespace-nowrap sm:flex-initial">
                        <x-lucide-receipt class="size-4 shrink-0" aria-hidden="true" />
                        <span>Lihat Nota</span>
                    </x-ui.button>
                    <x-ui.button :href="$indexRoute" variant="ghost" size="md" class="flex-1 whitespace-nowrap sm:flex-initial">
                        <x-lucide-arrow-left class="size-4 shrink-0" aria-hidden="true" />
                        <span>Kembali</span>
                    </x-ui.button>
                </div>
            </div>
        </div>

        {{-- Alert Status & Validasi --}}
        @if (session('success'))
            <x-ui.alert variant="success" dismissible>
                {{ session('success') }}
            </x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert variant="destructive" title="Verifikasi tidak dapat diproses:" dismissible>
                <ul class="list-inside list-disc space-y-0.5 pl-1 text-sm font-normal">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- Konten Utama Grid --}}
        <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-5">
            {{-- Pratinjau Bukti Pembayaran --}}
            <div
                class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 xl:col-span-3"
                x-data="{ proofError: false }"
                x-init="if ($refs.proofImg && $refs.proofImg.complete && $refs.proofImg.naturalWidth === 0) { proofError = true; }"
            >
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3.5">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Pratinjau Bukti Pembayaran</h2>
                    @if ($proofUrl)
                        <a
                            href="{{ $proofUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm"
                        >
                            <x-lucide-zoom-in class="size-3.5" aria-hidden="true" />
                            <span>Buka ukuran penuh</span>
                        </a>
                    @endif
                </div>

                @if ($proofUrl)
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                        <a
                            x-show="!proofError"
                            href="{{ $proofUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
                            title="Klik untuk memperbesar gambar bukti pembayaran"
                        >
                            <img
                                x-ref="proofImg"
                                src="{{ $proofUrl }}"
                                alt="Bukti {{ $payment->method }} untuk nota {{ $transaction->transaction_code }}"
                                x-on:error="proofError = true"
                                x-on:load="proofError = false"
                                class="mx-auto max-h-[70vh] w-full object-contain"
                            >
                        </a>

                        <div x-show="proofError" x-cloak class="flex flex-col items-center justify-center gap-2.5 px-4 py-12 text-center">
                            <x-lucide-image-off class="size-7 text-slate-500" aria-hidden="true" />
                            <p class="text-xs font-medium text-slate-600 sm:text-sm">
                                Pratinjau gambar bukti tidak dapat dimuat di browser.
                            </p>
                            <a
                                href="{{ $proofUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-10 pointer-coarse:min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                            >
                                <span>Buka Berkas Bukti</span>
                                <x-lucide-external-link class="size-3.5" aria-hidden="true" />
                            </a>
                        </div>
                    </div>
                    <p x-show="!proofError" class="mt-2 text-xs text-slate-500">Pilih gambar untuk melihat ukuran penuh di tab baru.</p>
                @else
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/50 p-10 text-center text-sm text-slate-500">
                        Pembayaran ini tidak memiliki berkas bukti.
                    </div>
                @endif
            </div>

            {{-- Kolom Kanan: Nominal, Keputusan Verifikasi & Riwayat --}}
            <div class="space-y-6 xl:col-span-2">
                {{-- Ringkasan Pembayaran & Tagihan --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Nominal Diajukan</p>
                            <p class="mt-1.5 font-mono text-2xl font-bold tracking-tight tabular-nums text-slate-900 sm:text-3xl">
                                <x-ui.money :value="$payment->amount" />
                            </p>
                            <p class="mt-1 text-xs font-medium text-slate-600 sm:text-sm">
                                {{ $payment->method }} &middot; {{ $payment->payment_type }}
                            </p>
                        </div>
                        <x-ui.verification-badge :status="$payment->verification_status" size="md" />
                    </div>

                    <dl class="mt-5 space-y-2.5 border-t border-slate-100 pt-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-slate-600">
                            <dt>Total Tagihan</dt>
                            <dd class="font-mono font-bold tabular-nums text-slate-900">
                                <x-ui.money :value="$transaction->total_amount" />
                            </dd>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-slate-600">
                            <dt>Sudah Dibayar (valid)</dt>
                            <dd class="font-mono font-semibold tabular-nums text-brand-700">
                                <x-ui.money :value="$transaction->total_paid" />
                            </dd>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5 text-sm">
                            <dt class="font-bold text-slate-800">Sisa Tagihan</dt>
                            <dd class="font-mono font-bold tabular-nums {{ $remainingAmount > 0 ? 'text-amber-800' : 'text-emerald-700' }}">
                                <x-ui.money :value="$remainingAmount" />
                            </dd>
                        </div>
                    </dl>

                    @if ($payment->verified_at)
                        <div class="mt-4 border-t border-slate-100 pt-4 text-xs leading-relaxed text-slate-600 sm:text-sm">
                            <p>
                                Diproses oleh <span class="font-semibold text-slate-800">{{ $payment->verifier?->name ?? '-' }}</span>
                                pada <span class="tabular-nums">{{ $payment->verified_at->format('d M Y, H:i') }}</span>.
                            </p>
                            @if ($payment->verification_notes)
                                <p class="mt-1.5 rounded-xl border border-slate-200/80 bg-slate-50 px-3 py-2 text-slate-700">
                                    <span class="font-semibold text-slate-900">Catatan:</span> {{ $payment->verification_notes }}
                                </p>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Keputusan Verifikasi --}}
                @if ($isPending)
                    <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                        <div>
                            <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Keputusan Verifikasi</h2>
                            <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">
                                Cocokkan nominal, tanggal, dan rekening/merchant tujuan pada bukti sebelum menyetujui.
                            </p>
                        </div>

                        @if ($exceedsRemaining)
                            <x-ui.alert variant="warning">
                                Nominal bukti melebihi sisa tagihan saat ini. Pembayaran ini tidak dapat disetujui. Tolak dan hubungi pelanggan.
                            </x-ui.alert>
                        @endif

                        {{-- Form Setujui --}}
                        <form
                            method="POST"
                            action="{{ $verifyRoute }}"
                            x-show="!showReject"
                            @submit="submitting = true"
                        >
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="verification_status" value="Terverifikasi">
                            <div class="grid grid-cols-2 gap-2.5">
                                <x-ui.button
                                    type="submit"
                                    size="md"
                                    :disabled="$exceedsRemaining"
                                    x-bind:disabled="{{ $exceedsRemaining ? 'true' : 'submitting' }}"
                                    class="w-full"
                                >
                                    <x-lucide-check class="size-4" aria-hidden="true" />
                                    <span x-text="submitting ? 'Memproses...' : 'Setujui'">Setujui</span>
                                </x-ui.button>
                                <x-ui.button
                                    type="button"
                                    variant="danger-outline"
                                    size="md"
                                    class="w-full"
                                    @click="showReject = true; $nextTick(() => $refs.rejectNotes?.focus())"
                                >
                                    <x-lucide-x class="size-4" aria-hidden="true" />
                                    <span>Tolak</span>
                                </x-ui.button>
                            </div>
                        </form>

                        {{-- Form Penolakan --}}
                        <form
                            method="POST"
                            action="{{ $verifyRoute }}"
                            x-show="showReject"
                            x-cloak
                            class="space-y-3"
                            @submit="submitting = true"
                        >
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="verification_status" value="Ditolak">
                            <div>
                                <label for="verification-notes" class="block text-sm font-semibold text-slate-700">
                                    Alasan Penolakan <span class="text-rose-600" aria-hidden="true">*</span>
                                </label>
                                <textarea
                                    x-ref="rejectNotes"
                                    id="verification-notes"
                                    name="verification_notes"
                                    rows="4"
                                    maxlength="500"
                                    required
                                    @keydown.ctrl.enter="submitWithShortcut($event)"
                                    @keydown.meta.enter="submitWithShortcut($event)"
                                    aria-describedby="{{ $errors->has('verification_notes') ? 'reject-help reject-error' : 'reject-help' }}"
                                    @error('verification_notes')
                                        aria-invalid="true"
                                    @enderror
                                    placeholder="Contoh: Nominal pada bukti tidak sesuai, gambar buram, atau dana belum masuk ke rekening."
                                    class="mt-1.5 w-full resize-y rounded-xl border border-slate-300 p-3 text-base text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                >{{ old('verification_notes') }}</textarea>
                                <p id="reject-help" class="mt-1 text-xs text-slate-500">
                                    Maksimal 500 karakter. Tekan Ctrl+Enter untuk langsung menolak.
                                </p>
                                @error('verification_notes')
                                    <p id="reject-error" class="mt-1 text-xs font-semibold text-rose-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-col-reverse gap-2 sm:grid sm:grid-cols-2">
                                <x-ui.button type="button" variant="secondary" size="md" class="w-full" @click="showReject = false">
                                    Batal
                                </x-ui.button>
                                <x-ui.button type="submit" variant="danger" size="md" x-bind:disabled="submitting" class="w-full">
                                    <template x-if="submitting">
                                        <x-lucide-loader-2 class="size-4 animate-spin" aria-hidden="true" />
                                    </template>
                                    <span x-text="submitting ? 'Menolak...' : 'Konfirmasi Tolak'">Konfirmasi Tolak</span>
                                </x-ui.button>
                            </div>
                        </form>
                    </div>
                @endif

                {{-- Riwayat Pembayaran Nota --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                    <h2 class="mb-3 text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                        Pembayaran Lain pada Nota Ini
                    </h2>
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($transaction->payments->sortByDesc('id') as $otherPayment)
                            <li @class([
                                'flex flex-wrap items-center justify-between gap-2.5 py-3 first:pt-0 last:pb-0',
                                'rounded-lg bg-brand-50/40 px-2.5 -mx-2.5 font-semibold' => $otherPayment->is($payment),
                            ])>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <p class="font-mono font-bold tabular-nums text-slate-900">
                                            <x-ui.money :value="$otherPayment->amount" />
                                        </p>
                                        @if ($otherPayment->is($payment))
                                            <x-ui.badge tone="brand" size="xs">Ditinjau</x-ui.badge>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $otherPayment->paid_at?->format('d M Y, H:i') ?? '-' }} &middot; {{ $otherPayment->method }}
                                    </p>
                                </div>
                                <x-ui.verification-badge :status="$otherPayment->verification_status" size="sm" class="shrink-0" />
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-layouts::app>
