@php
    $routePrefix = request()->routeIs('admin.*') ? 'admin' : 'staff';
    $indexRoute = route("{$routePrefix}.complaints.index");
    $updateRoute = route("{$routePrefix}.complaints.update", $complaint);
    $transactionRoute = $complaint->transaction_id
        ? route("{$routePrefix}.transactions.show", $complaint->transaction_id)
        : null;

    $isOverdue = $complaint->status !== 'Selesai' && $complaint->deadline_at->isPast();
@endphp

<x-layouts::app title="Detail Pengaduan {{ $complaint->complaint_code }}">
    <div
        class="space-y-6"
        x-data="{
            copied: false,
            copyCode(code) {
                if (!code) {
                    return;
                }
                navigator.clipboard?.writeText(code);
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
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
                            Kelola Pengaduan
                        </a>
                    </li>
                    <li aria-hidden="true">/</li>
                    <li>
                        <span class="font-mono font-semibold text-slate-700" aria-current="page">{{ $complaint->complaint_code }}</span>
                    </li>
                </ol>
            </nav>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <a
                        href="{{ $indexRoute }}"
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        title="Kembali ke Daftar Pengaduan"
                        aria-label="Kembali ke Daftar Pengaduan"
                    >
                        <x-lucide-arrow-left class="size-4.5" aria-hidden="true" />
                    </a>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1 class="font-mono text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                                {{ $complaint->complaint_code }}
                            </h1>

                            @if ($complaint->status === 'Menunggu')
                                <x-ui.badge tone="warning" size="md" dot>
                                    Menunggu
                                </x-ui.badge>
                            @elseif ($complaint->status === 'Diproses')
                                <x-ui.badge tone="info" size="md" dot pulse>
                                    Sedang Diproses
                                </x-ui.badge>
                            @else
                                <x-ui.badge tone="success" size="md" dot>
                                    Selesai
                                </x-ui.badge>
                            @endif

                            <button
                                type="button"
                                @click="copyCode(@js($complaint->complaint_code))"
                                class="inline-flex min-h-8 pointer-coarse:min-h-11 items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:border-brand-300 hover:bg-slate-50 hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                            >
                                <x-lucide-copy class="size-3.5 shrink-0" aria-hidden="true" />
                                <span x-text="copied ? 'Tersalin' : 'Salin kode'">Salin kode</span>
                            </button>
                            <span class="sr-only" role="status" aria-live="polite" x-text="copied ? 'Kode tiket pengaduan disalin ke papan klip.' : ''"></span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                            Diajukan pada {{ $complaint->created_at->translatedFormat('l, d F Y - H:i') }} WIB
                        </p>
                    </div>
                </div>

                <div class="hidden shrink-0 sm:block">
                    <x-ui.button :href="$indexRoute" variant="secondary" size="md">
                        <x-lucide-arrow-left class="size-4" aria-hidden="true" />
                        <span>Daftar Pengaduan</span>
                    </x-ui.button>
                </div>
            </div>
        </div>

        {{-- Alert Validasi --}}
        @if ($errors->any())
            <x-ui.alert variant="destructive" title="Pembaruan pengaduan tidak dapat diproses:" dismissible>
                <ul class="list-inside list-disc space-y-0.5 pl-1 text-sm font-normal">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- Konten Utama Grid --}}
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
            {{-- Kolom Kiri: Rincian Keluhan & Nota --}}
            <div class="space-y-6 xl:col-span-3">
                {{-- Kartu Detail Masalah --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Rincian Pengaduan Pelanggan</h2>

                    <div class="mt-4 border-b border-slate-100 pb-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Subjek Keluhan</p>
                        <p class="mt-1 text-base font-semibold text-slate-900">{{ $complaint->subject }}</p>
                    </div>

                    <div class="mt-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Uraian Masalah / Kendala</p>
                        <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-700">{{ $complaint->description }}</p>
                    </div>

                    {{-- Bukti Foto Lampiran --}}
                    @if ($complaint->photo_path)
                        <div
                            class="mt-6 border-t border-slate-100 pt-5"
                            x-data="{ photoError: false }"
                            x-init="if ($refs.photoImg && $refs.photoImg.complete && $refs.photoImg.naturalWidth === 0) { photoError = true; }"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Bukti Foto Kendala / Pakaian</p>
                                <a
                                    href="{{ $complaint->photo_url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                >
                                    <x-lucide-zoom-in class="size-3.5" aria-hidden="true" />
                                    <span>Lihat Ukuran Penuh</span>
                                </a>
                            </div>
                            <div class="mt-2 max-w-md overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                <a
                                    x-show="!photoError"
                                    href="{{ $complaint->photo_url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="group relative block focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
                                    title="Klik untuk memperbesar gambar"
                                >
                                    <img
                                        x-ref="photoImg"
                                        src="{{ $complaint->photo_url }}"
                                        alt="Foto Bukti Komplain {{ $complaint->complaint_code }}"
                                        x-on:error="photoError = true"
                                        x-on:load="photoError = false"
                                        class="max-h-96 w-full object-contain"
                                    >
                                    <div class="pointer-events-none absolute inset-0 flex items-center justify-center bg-slate-900/0 opacity-0 transition group-hover:bg-slate-900/25 group-hover:opacity-100">
                                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white/95 px-3 py-1.5 text-sm font-semibold text-slate-800">
                                            <x-lucide-zoom-in class="size-4" aria-hidden="true" />
                                            <span>Lihat Ukuran Penuh</span>
                                        </span>
                                    </div>
                                </a>
                                <div x-show="photoError" x-cloak class="flex flex-col items-center justify-center gap-2 px-4 py-8 text-center">
                                    <x-lucide-image-off class="size-6 text-slate-500" aria-hidden="true" />
                                    <p class="text-xs font-medium text-slate-600">Pratinjau foto tidak dapat dimuat di browser.</p>
                                    <a
                                        href="{{ $complaint->photo_url }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    >
                                        <span>Buka Berkas Foto</span>
                                        <x-lucide-external-link class="size-3.5" aria-hidden="true" />
                                    </a>
                                </div>
                            </div>
                            <p x-show="!photoError" class="mt-1.5 text-xs text-slate-500">Pilih foto untuk melihat ukuran penuh di tab baru.</p>
                        </div>
                    @endif
                </div>

                {{-- Kartu Rincian Transaksi --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Informasi Nota Transaksi Terkait</h2>
                        @if ($transactionRoute)
                            <a
                                href="{{ $transactionRoute }}"
                                class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-brand-700 transition hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                            >
                                <span>Buka Nota POS</span>
                                <x-lucide-external-link class="size-3.5" aria-hidden="true" />
                            </a>
                        @endif
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Nomor Nota Transaksi</p>
                            <p class="mt-0.5 font-mono font-bold text-slate-900">{{ $complaint->transaction?->transaction_code ?? '-' }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Status Transaksi Cucian</p>
                            <p class="mt-0.5 font-semibold text-slate-800">{{ $complaint->transaction?->status?->value ?? (string) $complaint->transaction?->status ?: '-' }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Nama Pelanggan</p>
                            <p class="mt-0.5 truncate font-semibold text-slate-900">{{ $complaint->transaction?->customer?->name ?? 'Pelanggan Umum' }}</p>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-slate-500">Nomor Telepon / WhatsApp</p>
                            <p class="mt-0.5 break-all font-mono text-slate-800">{{ $complaint->transaction?->customer?->phone ?? '-' }}</p>
                        </div>
                    </div>

                    {{-- Layanan Dalam Transaksi --}}
                    @if ($complaint->transaction?->details && $complaint->transaction->details->isNotEmpty())
                        <div class="mt-5 border-t border-slate-100 pt-4">
                            <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Item Layanan</p>
                            <div class="divide-y divide-slate-100 rounded-xl border border-slate-200/80 bg-slate-50/70">
                                @foreach ($complaint->transaction->details as $detail)
                                    <div class="flex items-center justify-between gap-2 px-3 py-2.5 text-sm">
                                        <span class="min-w-0 truncate font-medium text-slate-800">{{ $detail->service?->name ?? 'Layanan Laundry' }}</span>
                                        <span class="shrink-0 font-mono text-xs font-semibold text-slate-700 sm:text-sm">
                                            {{ str_replace('.', ',', (string) (float) ($detail->weight ?? 0)) }} {{ $detail->service?->unit ?? 'kg' }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Kolom Kanan: Form Tindak Lanjut & SLA --}}
            <div class="space-y-6 xl:col-span-2">
                {{-- Kartu Form Tindak Lanjut Staf --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                    <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Tindak Lanjut &amp; Tanggapan</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Perbarui tahapan penanganan dan tulis pesan solusi untuk pelanggan.
                    </p>

                    <form
                        method="POST"
                        action="{{ $updateRoute }}"
                        class="mt-5 space-y-4"
                        x-data="{
                            submitting: false,
                            statusValue: @js(old('status', $complaint->status)),
                            submitWithShortcut(event) {
                                if (event.isComposing || this.submitting) {
                                    return;
                                }
                                event.preventDefault();
                                event.target.closest('form')?.requestSubmit();
                            }
                        }"
                        @submit="submitting = true"
                    >
                        @csrf
                        @method('PATCH')

                        {{-- Pilihan Status --}}
                        <div>
                            <label for="status" class="block text-sm font-semibold text-slate-700">
                                Status Penanganan <span class="text-rose-600" aria-hidden="true">*</span>
                            </label>
                            <select
                                id="status"
                                name="status"
                                x-model="statusValue"
                                required
                                @error('status')
                                    aria-invalid="true"
                                    aria-describedby="status-error"
                                @enderror
                                class="mt-1.5 min-h-11 block w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-3.5 pr-8 text-base font-medium text-slate-800 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            >
                                <option value="Menunggu" @selected(old('status', $complaint->status) === 'Menunggu')>
                                    Menunggu Tindak Lanjut
                                </option>
                                <option value="Diproses" @selected(old('status', $complaint->status) === 'Diproses')>
                                    Sedang Diproses
                                </option>
                                <option value="Selesai" @selected(old('status', $complaint->status) === 'Selesai')>
                                    Selesai Ditangani
                                </option>
                            </select>
                            @error('status')
                                <p id="status-error" class="mt-1.5 text-sm font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Textarea Response --}}
                        <div>
                            <label for="response" class="block text-sm font-semibold text-slate-700">
                                Tanggapan / Solusi untuk Pelanggan
                                <span x-show="statusValue === 'Selesai'" x-cloak class="text-rose-600" aria-hidden="true">*</span>
                            </label>
                            <textarea
                                id="response"
                                name="response"
                                rows="6"
                                :required="statusValue === 'Selesai'"
                                @keydown.ctrl.enter="submitWithShortcut($event)"
                                @keydown.meta.enter="submitWithShortcut($event)"
                                aria-describedby="{{ $errors->has('response') ? 'response-help response-error' : 'response-help' }}"
                                @error('response')
                                    aria-invalid="true"
                                @enderror
                                placeholder="Contoh: Kami mohon maaf atas ketidaknyamanannya. Pakaian kemeja telah kami cuci ulang dan noda sudah bersih. Pakaian siap diambil kembali di outlet."
                                class="mt-1.5 block w-full resize-y rounded-xl border border-slate-200 p-3 text-base text-slate-800 transition placeholder:text-slate-500 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            >{{ old('response', $complaint->response) }}</textarea>
                            <p id="response-help" class="mt-1.5 text-xs text-slate-500">
                                Tanggapan dibaca langsung oleh pelanggan di dashboard mereka (wajib diisi saat status Selesai). Tekan Ctrl+Enter untuk langsung menyimpan.
                            </p>
                            @error('response')
                                <p id="response-error" role="alert" class="mt-1 text-sm font-medium text-rose-700">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Tombol Simpan --}}
                        <div class="pt-1">
                            <x-ui.button type="submit" x-bind:disabled="submitting" class="w-full">
                                <template x-if="submitting">
                                    <x-lucide-loader-2 class="size-4 animate-spin" aria-hidden="true" />
                                </template>
                                <template x-if="!submitting">
                                    <x-lucide-save class="size-4" aria-hidden="true" />
                                </template>
                                <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pembaruan'">Simpan Pembaruan</span>
                            </x-ui.button>
                        </div>
                    </form>

                    {{-- Info Petugas Penangan --}}
                    @if ($complaint->handler)
                        <div class="mt-5 border-t border-slate-100 pt-4 text-sm text-slate-500">
                            <p class="font-medium text-slate-700">Ditangani Terakhir Oleh:</p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                                <div class="flex size-7 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-700">
                                    {{ str($complaint->handler->name)->substr(0, 1)->upper() }}
                                </div>
                                <span class="font-semibold text-slate-800">{{ $complaint->handler->name }}</span>
                                <span class="text-xs text-slate-500">({{ $complaint->handler->role }})</span>
                            </div>
                            @if ($complaint->handled_at)
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $complaint->handled_at->translatedFormat('d M Y, H:i') }} WIB
                                </p>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Kartu Komitmen SLA --}}
                <div @class([
                    'rounded-2xl border p-4 sm:p-6 transition',
                    'border-rose-200 bg-rose-50/50' => $isOverdue,
                    'border-slate-200 bg-white' => ! $isOverdue,
                ])>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <div @class([
                            'flex size-9 shrink-0 items-center justify-center rounded-xl',
                            'bg-rose-100 text-rose-700' => $isOverdue,
                            'bg-brand-50 text-brand-700' => ! $isOverdue,
                        ])>
                            <x-lucide-clock class="size-4" aria-hidden="true" />
                        </div>
                        <h3 @class([
                            'text-xs font-bold uppercase tracking-wider',
                            'text-rose-800' => $isOverdue,
                            'text-slate-700' => ! $isOverdue,
                        ])>
                            Target SLA (2 Hari Kerja)
                        </h3>
                    </div>

                    <div class="mt-3">
                        <p class="text-xs font-medium text-slate-500">Batas Waktu Penanganan:</p>
                        <p class="mt-0.5 text-sm font-semibold text-slate-900">
                            {{ $complaint->deadline_at->translatedFormat('l, d F Y') }}
                        </p>
                        <p @class([
                            'mt-1 text-sm font-medium',
                            'text-rose-700' => $isOverdue,
                            'text-emerald-700' => ! $isOverdue,
                        ])>
                            @if ($complaint->status === 'Selesai')
                                Tiket telah terselesaikan dengan baik.
                            @elseif ($isOverdue)
                                Waktu SLA telah terlewati {{ $complaint->deadline_at->diffForHumans() }}. Harap segera diselesaikan.
                            @else
                                Sisa waktu: {{ $complaint->deadline_at->diffForHumans() }}.
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts::app>
