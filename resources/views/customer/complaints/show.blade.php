@php
    $isPastDeadline = $complaint->status !== 'Selesai' && now()->gt($complaint->deadline_at);
    $trx = $complaint->transaction;

    // Hitung step aktif stepper (1: Menunggu, 2: Diproses, 3: Selesai)
    $currentStep = match ($complaint->status) {
        'Diproses' => 2,
        'Selesai' => 3,
        default => 1,
    };
@endphp

<x-layouts::app title="Rincian Pengaduan - {{ $complaint->complaint_code }}">
    <div
        class="space-y-6"
        x-data="{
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
    >
        {{-- Breadcrumb & Header Halaman --}}
        <div>
            <nav aria-label="Breadcrumb" class="mb-2 text-xs font-medium text-slate-500">
                <ol class="flex flex-wrap items-center gap-1.5">
                    <li><span class="font-semibold text-brand-700">CUCI.IN</span></li>
                    <li aria-hidden="true">/</li>
                    <li>
                        <a
                            href="{{ route('customer.complaints.index') }}"
                            class="rounded transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            Pengaduan
                        </a>
                    </li>
                    <li aria-hidden="true">/</li>
                    <li>
                        <span class="font-mono font-semibold text-slate-700" aria-current="page">{{ $complaint->complaint_code }}</span>
                    </li>
                </ol>
            </nav>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="font-mono text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                            {{ $complaint->complaint_code }}
                        </h1>
                        @if ($complaint->status === 'Menunggu')
                            <x-ui.badge tone="warning" size="md" dot>
                                Menunggu Penanganan
                            </x-ui.badge>
                        @elseif ($complaint->status === 'Diproses')
                            <x-ui.badge tone="info" size="md" dot>
                                Sedang Diproses
                            </x-ui.badge>
                        @elseif ($complaint->status === 'Selesai')
                            <x-ui.badge tone="success" size="md" dot>
                                Tuntas Selesai
                            </x-ui.badge>
                        @else
                            <x-ui.badge tone="neutral" size="md">
                                {{ $complaint->status }}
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
                        <span class="sr-only" role="status" aria-live="polite" x-text="copied ? 'Kode pengaduan disalin ke papan klip.' : ''"></span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                        Diajukan pada {{ $complaint->created_at->translatedFormat('l, d F Y - H:i') }} WIB
                    </p>
                </div>

                <div class="shrink-0">
                    <x-ui.button :href="route('customer.complaints.index')" variant="secondary" size="md">
                        <x-lucide-arrow-left class="size-4" aria-hidden="true" />
                        <span>Kembali ke Daftar</span>
                    </x-ui.button>
                </div>
            </div>
        </div>

        @if (session('status'))
            <x-ui.alert variant="success" dismissible>
                {{ session('status') }}
            </x-ui.alert>
        @endif

        {{-- Complaint Progress Stepper --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
            <h2 class="mb-6 text-xs font-bold uppercase tracking-wider text-slate-600">
                Tahapan Penanganan Tiket Keluhan
            </h2>

            <div class="relative mx-auto max-w-2xl">
                {{-- Track Garis Horizontal Stepper --}}
                <div class="absolute left-[16.666%] right-[16.666%] top-5 h-1 -translate-y-1/2 bg-slate-200" aria-hidden="true">
                    <div
                        class="h-full bg-brand-700 transition-all duration-300 {{ $currentStep === 1 ? 'w-0' : ($currentStep === 2 ? 'w-1/2' : 'w-full') }}"
                    ></div>
                </div>

                <ol class="relative grid grid-cols-3 gap-2">
                    {{-- Langkah 1: Diajukan --}}
                    <li class="flex flex-col items-center text-center" @if ($currentStep === 1) aria-current="step" @endif>
                        @if ($currentStep > 1)
                            <div class="relative flex size-10 items-center justify-center rounded-full bg-brand-700 font-bold text-white">
                                <x-lucide-check class="size-5" aria-hidden="true" />
                            </div>
                        @else
                            <div class="relative flex size-10 items-center justify-center rounded-full bg-brand-700 font-bold text-white ring-4 ring-brand-100">
                                <x-lucide-file-text class="size-5" aria-hidden="true" />
                            </div>
                        @endif
                        <p class="mt-2 text-xs font-bold text-slate-900">Laporan Diajukan</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $complaint->created_at->translatedFormat('d M, H:i') }}</p>
                    </li>

                    {{-- Langkah 2: Pemeriksaan Staf --}}
                    <li class="flex flex-col items-center text-center" @if ($currentStep === 2) aria-current="step" @endif>
                        @if ($currentStep > 2)
                            <div class="relative flex size-10 items-center justify-center rounded-full bg-brand-700 font-bold text-white">
                                <x-lucide-check class="size-5" aria-hidden="true" />
                            </div>
                        @elseif ($currentStep === 2)
                            <div class="relative flex size-10 items-center justify-center rounded-full bg-brand-700 font-bold text-white ring-4 ring-brand-100">
                                <x-lucide-clock class="size-5" aria-hidden="true" />
                            </div>
                        @else
                            <div class="relative flex size-10 items-center justify-center rounded-full border-2 border-slate-200 bg-white font-bold text-slate-500">
                                <x-lucide-clock class="size-5" aria-hidden="true" />
                            </div>
                        @endif
                        <p class="mt-2 text-xs font-bold text-slate-900">Pemeriksaan Tim</p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            @if ($currentStep >= 2)
                                Sedang ditangani
                            @else
                                Dalam antrean
                            @endif
                        </p>
                    </li>

                    {{-- Langkah 3: Selesai & Solusi --}}
                    <li class="flex flex-col items-center text-center" @if ($currentStep === 3) aria-current="step" @endif>
                        @if ($currentStep === 3)
                            <div class="relative flex size-10 items-center justify-center rounded-full bg-emerald-600 font-bold text-white ring-4 ring-emerald-100">
                                <x-lucide-check-circle-2 class="size-5" aria-hidden="true" />
                            </div>
                        @else
                            <div class="relative flex size-10 items-center justify-center rounded-full border-2 border-slate-200 bg-white font-bold text-slate-500">
                                <x-lucide-check-circle-2 class="size-5" aria-hidden="true" />
                            </div>
                        @endif
                        <p class="mt-2 text-xs font-bold text-slate-900">Tuntas &amp; Solusi</p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            @if ($currentStep >= 3)
                                {{ $complaint->handled_at?->translatedFormat('d M, H:i') ?? 'Selesai' }}
                            @else
                                Menunggu tanggapan
                            @endif
                        </p>
                    </li>
                </ol>
            </div>
        </div>

        {{-- Konten Utama Grid (2 Kolom Seimbang) --}}
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
            {{-- Kolom Kiri (3 Kolom): Keluhan, Uraian, Bukti Foto, & Tanggapan Staf --}}
            <div class="space-y-6 xl:col-span-3">
                {{-- Kartu Detail Masalah --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-6">
                    <h2 class="text-base font-semibold tracking-tight text-slate-900 sm:text-lg">Rincian Pengaduan Pelanggan</h2>

                    <div class="mt-4 border-b border-slate-100 pb-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Subjek Keluhan</p>
                        <p class="mt-1 text-base font-semibold text-slate-900 break-words">{{ $complaint->subject }}</p>
                    </div>

                    <div class="mt-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Uraian Masalah / Kendala</p>
                        <div class="mt-2 rounded-xl border border-slate-200/80 bg-slate-50 p-4 text-sm leading-relaxed text-slate-800 whitespace-pre-line break-words">
                            {{ $complaint->description }}
                        </div>
                    </div>

                    {{-- Bukti Foto Lampiran --}}
                    @if ($complaint->photo_path)
                        <div class="mt-6 border-t border-slate-100 pt-5">
                            <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Bukti Foto Kendala / Pakaian</p>
                            <div class="inline-block max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-slate-50">
                                <a
                                    href="{{ $complaint->photo_url }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="Buka foto bukti komplain {{ $complaint->complaint_code }} ukuran penuh"
                                    class="group relative block focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                >
                                    <img
                                        src="{{ $complaint->photo_url }}"
                                        alt="Foto Bukti Komplain {{ $complaint->complaint_code }}"
                                        loading="lazy"
                                        class="max-h-80 w-full object-contain"
                                    />
                                    <div class="absolute inset-0 flex items-center justify-center bg-slate-900/40 opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100">
                                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/95 px-3 py-1.5 text-xs font-semibold text-slate-800 sm:text-sm">
                                            <x-lucide-zoom-in class="size-4" aria-hidden="true" />
                                            <span>Lihat Ukuran Penuh</span>
                                        </span>
                                    </div>
                                </a>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Kartu Respons Staf / Tindak Lanjut --}}
                <div class="space-y-3 rounded-2xl border @if ($complaint->response) border-emerald-200 bg-emerald-50/20 @else border-slate-200 bg-white @endif p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-xl @if ($complaint->response) bg-emerald-100 text-emerald-700 @else bg-slate-100 text-slate-500 @endif">
                                <x-lucide-message-square class="size-4" aria-hidden="true" />
                            </div>
                            <h2 class="text-sm font-bold text-slate-900">Tanggapan Resmi Tim Staf CUCI.IN</h2>
                        </div>

                        @if ($complaint->handled_at)
                            <span class="text-xs text-slate-500">
                                Ditangani: {{ $complaint->handled_at->translatedFormat('d M Y, H:i') }} WIB
                            </span>
                        @endif
                    </div>

                    @if ($complaint->response)
                        <div class="mt-2 rounded-xl border border-emerald-100 bg-white p-4 text-sm leading-relaxed text-slate-800 whitespace-pre-line break-words">
                            {{ $complaint->response }}
                        </div>
                        <div class="flex items-center gap-1.5 pt-1 text-xs text-slate-500">
                            <span>Ditindaklanjuti oleh:</span>
                            <strong class="font-semibold text-slate-800">{{ $complaint->handler?->name ?? 'Staf Operasional' }}</strong>
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 p-6 text-center">
                            <x-lucide-clock class="mx-auto mb-2 size-7 text-slate-500" aria-hidden="true" />
                            <p class="text-sm font-semibold text-slate-800">
                                Pengaduan Anda sedang dalam antrean pemeriksaan operasional workshop.
                            </p>
                            <p class="mx-auto mt-1 max-w-md text-xs leading-relaxed text-slate-500">
                                Staf kami akan memeriksa fisik pakaian atau data pengerjaan cucian Anda dan memberikan solusi maksimal dalam 2 hari kerja.
                            </p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Kolom Kanan (2 Kolom): Komitmen Waktu & SLA, Serta Nota Transaksi Terkait --}}
            <div class="space-y-6 xl:col-span-2">
                {{-- Kartu Komitmen Waktu & Batas SLA --}}
                <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                    <h2 class="border-b border-slate-100 pb-3 text-xs font-bold uppercase tracking-wider text-slate-600">
                        Komitmen Waktu &amp; SLA
                    </h2>

                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Waktu Pengajuan</span>
                            <x-lucide-calendar class="size-4 text-slate-500" aria-hidden="true" />
                        </div>
                        <p class="mt-1.5 text-sm font-bold text-slate-900">
                            {{ $complaint->created_at->translatedFormat('d F Y, H:i') }} WIB
                        </p>
                        <p class="text-xs text-slate-500">{{ $complaint->created_at->diffForHumans() }}</p>
                    </div>

                    <div class="border-t border-slate-100 pt-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Target SLA (Maks 2 Hari)</span>
                            <x-lucide-clock class="size-4 text-slate-500" aria-hidden="true" />
                        </div>
                        <p class="mt-1.5 text-sm font-bold text-slate-900">
                            {{ $complaint->deadline_at->translatedFormat('d F Y, H:i') }} WIB
                        </p>

                        <div class="mt-2">
                            @if ($complaint->status === 'Selesai')
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                    <x-lucide-check-circle-2 class="size-3.5 text-emerald-600" aria-hidden="true" />
                                    <span>Pengaduan tuntas tepat waktu</span>
                                </span>
                            @elseif ($isPastDeadline)
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700">
                                    <x-lucide-alert-circle class="size-3.5 text-rose-500" aria-hidden="true" />
                                    <span>Melewati batas SLA 2 hari</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                    <x-lucide-clock class="size-3.5 text-amber-600" aria-hidden="true" />
                                    <span>Target: {{ $complaint->deadline_at->diffForHumans() }}</span>
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Kartu Ringkasan Nota Transaksi Terkait --}}
                @if ($trx)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600">Nota Transaksi Terkait</h2>
                                <p class="mt-0.5 font-mono text-base font-bold text-brand-700">{{ $trx->transaction_code }}</p>
                            </div>
                            <a
                                href="{{ route('customer.transactions.index', ['selected' => $trx->transaction_code]) }}"
                                class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                            >
                                <span>Buka Nota</span>
                                <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                            </a>
                        </div>

                        <div class="mt-3 space-y-2.5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Tanggal Transaksi</span>
                                <span class="font-medium text-slate-900">{{ $trx->created_at->translatedFormat('d M Y') }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Status Cucian</span>
                                <x-ui.status-badge :status="$trx->status" size="sm" />
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Estimasi Selesai</span>
                                <span class="font-medium text-slate-900">{{ $trx->estimated_completed_at ? $trx->estimated_completed_at->translatedFormat('d M Y, H:i') : '-' }}</span>
                            </div>
                            <div class="flex items-center justify-between border-t border-slate-100 pt-2 font-bold">
                                <span class="text-slate-700">Total Tagihan</span>
                                <span class="text-slate-900"><x-ui.money :value="$trx->total_amount" /></span>
                            </div>
                        </div>

                        @if ($trx->details->isNotEmpty())
                            <div class="mt-4 border-t border-slate-100 pt-3">
                                <p class="mb-2 text-xs font-bold uppercase tracking-wider text-slate-500">Item Layanan</p>
                                <ul class="divide-y divide-slate-100 text-xs text-slate-700">
                                    @foreach ($trx->details as $detail)
                                        <li class="flex items-center justify-between py-1.5">
                                            <span>{{ $detail->service?->name ?? 'Layanan' }} ({{ number_format((float) $detail->weight, 2, ',', '.') }} kg)</span>
                                            <span class="font-semibold font-mono tabular-nums text-slate-900">Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts::app>
