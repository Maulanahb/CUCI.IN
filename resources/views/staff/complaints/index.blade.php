@php
    $currentStatus = request('status');
    $searchQuery = trim((string) request('search'));
    $hasFilters = $searchQuery !== '' || filled($currentStatus);
    $routePrefix = request()->routeIs('admin.*') ? 'admin' : 'staff';
    $currentRouteName = request()->route()?->getName() ?? "{$routePrefix}.complaints.index";

    $complaintsPayloadMap = $complaints->mapWithKeys(function ($complaint) use ($routePrefix) {
        $isOverdue = $complaint->status !== 'Selesai' && $complaint->deadline_at->isPast();

        return [
            $complaint->id => [
                'id' => $complaint->id,
                'complaint_code' => $complaint->complaint_code,
                'subject' => $complaint->subject,
                'description' => $complaint->description,
                'status' => $complaint->status,
                'deadline_formatted' => $complaint->deadline_at->translatedFormat('d M Y, H:i') . ' WIB',
                'deadline_human' => $complaint->deadline_at->diffForHumans(),
                'is_overdue' => $isOverdue,
                'created_at_formatted' => $complaint->created_at->translatedFormat('d M Y, H:i') . ' WIB',
                'photo_url' => $complaint->photo_url,
                'response' => $complaint->response ?? '',
                'handler_name' => $complaint->handler?->name,
                'handled_at_formatted' => $complaint->handled_at?->translatedFormat('d M Y, H:i') . ' WIB',
                'customer_name' => $complaint->transaction?->customer?->name ?? 'Pelanggan Umum',
                'customer_phone' => $complaint->transaction?->customer?->phone ?? '-',
                'transaction_code' => $complaint->transaction?->transaction_code ?? '-',
                'transaction_status' => $complaint->transaction?->status?->value ?? (string) $complaint->transaction?->status,
                'transaction_details' => $complaint->transaction?->details->map(fn ($d) => [
                    'name' => $d->service?->name ?? 'Layanan Laundry',
                    'qty' => str_replace('.', ',', (string) (float) ($d->weight ?? 0)),
                    'unit' => $d->service?->unit ?? 'kg',
                ])->values()->all() ?? [],
                'update_url' => route($routePrefix . '.complaints.update', $complaint),
                'show_url' => route($routePrefix . '.complaints.show', $complaint),
                'pos_url' => $complaint->transaction_id ? route($routePrefix . '.transactions.show', $complaint->transaction_id) : null,
            ],
        ];
    })->all();

    $statusTabs = [
        '' => ['label' => 'Semua', 'count' => $stats['total']],
        'Menunggu' => ['label' => 'Menunggu', 'count' => $stats['pending']],
        'Diproses' => ['label' => 'Diproses', 'count' => $stats['in_progress']],
        'Selesai' => ['label' => 'Selesai', 'count' => $stats['resolved']],
    ];
@endphp

<x-layouts::app title="Kelola Pengaduan Pelanggan">
    <div
        class="space-y-6"
        x-data="{
            complaintsMap: {{ Js::from($complaintsPayloadMap) }},
            selectedComplaint: null,
            sheetOpen: false,
            statusValue: 'Menunggu',
            responseValue: '',
            isSubmitting: false,
            photoError: false,

            openComplaintSheet(id) {
                this.selectedComplaint = this.complaintsMap[id] || null;
                if (!this.selectedComplaint) {
                    return;
                }
                this.statusValue = this.selectedComplaint.status;
                this.responseValue = this.selectedComplaint.response || '';
                this.isSubmitting = false;
                this.photoError = false;
                this.sheetOpen = true;
            },
            closeComplaintSheet() {
                this.sheetOpen = false;
            },
            submitWithShortcut(event) {
                if (event.isComposing || this.isSubmitting) {
                    return;
                }
                event.preventDefault();
                event.target.closest('form')?.requestSubmit();
            }
        }"
    >
        {{-- Header Halaman --}}
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Kelola Pengaduan Pelanggan</h1>
            <p class="mt-1.5 text-sm text-slate-600">
                Tinjau keluhan, tanggapi pelanggan, dan pantau batas waktu penanganan.
            </p>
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

        {{-- Strip Ringkasan KPI --}}
        <section aria-label="Ringkasan pengaduan" class="grid grid-cols-2 overflow-hidden rounded-2xl border border-slate-200 bg-white lg:grid-cols-4">
            <div class="border-b border-r border-slate-200 p-4 sm:p-5 lg:border-b-0 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Total tiket</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900 sm:mt-4 sm:text-3xl">{{ $stats['total'] }}</p>
                <p class="mt-1.5 text-xs text-slate-500">Seluruh pengaduan tercatat</p>
            </div>
            <div class="border-b border-slate-200 p-4 sm:p-5 lg:border-b-0 lg:border-r lg:p-6">
                <p class="text-sm font-medium text-slate-600">Menunggu respons</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-amber-800 sm:mt-4 sm:text-3xl">{{ $stats['pending'] }}</p>
                <p class="mt-1.5 text-xs text-slate-500">Belum ditindaklanjuti</p>
            </div>
            <div class="border-r border-slate-200 p-4 sm:p-5 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Sedang diproses</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-sky-700 sm:mt-4 sm:text-3xl">{{ $stats['in_progress'] }}</p>
                <p class="mt-1.5 text-xs text-slate-500">Dalam penanganan staf</p>
            </div>
            <div class="p-4 sm:p-5 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Selesai ditangani</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-emerald-700 sm:mt-4 sm:text-3xl">{{ $stats['resolved'] }}</p>
                <p class="mt-1.5 text-xs text-slate-500">Pengaduan selesai</p>
            </div>
        </section>

        {{-- Daftar Tiket Pengaduan --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 p-4 sm:p-5">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="complaints-table-heading" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                                Daftar Tiket Pengaduan
                            </h2>
                            @if ($stats['pending'] > 0)
                                <x-ui.badge tone="warning" size="xs" dot>
                                    {{ $stats['pending'] }} Menunggu
                                </x-ui.badge>
                            @endif
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                            Pilih tiket untuk memeriksa bukti lampiran dan memperbarui tindak lanjut.
                        </p>
                    </div>

                    {{-- Pencarian --}}
                    <search class="block w-full shrink-0 lg:w-96">
                        <form method="GET" action="{{ route($currentRouteName) }}" class="flex items-center gap-2">
                            @if ($currentStatus)
                                <input type="hidden" name="status" value="{{ $currentStatus }}">
                            @endif
                            <div class="relative min-w-0 flex-1">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                                    <x-lucide-search class="size-4" aria-hidden="true" />
                                </div>
                                <input
                                    type="search"
                                    name="search"
                                    aria-label="Cari kode tiket, subjek, nota, atau nama pelanggan"
                                    value="{{ $searchQuery }}"
                                    spellcheck="false"
                                    autocomplete="off"
                                    enterkeyhint="search"
                                    placeholder="Cari tiket, nota, nama..."
                                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 {{ $searchQuery !== '' ? 'pr-11' : 'pr-4' }} text-base text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                >
                                @if ($searchQuery !== '')
                                    <a
                                        href="{{ route($currentRouteName, array_filter(['status' => $currentStatus])) }}"
                                        class="absolute inset-y-0 right-0 inline-flex size-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
                                        title="Hapus pencarian"
                                        aria-label="Hapus pencarian"
                                    >
                                        <x-lucide-x class="size-4" aria-hidden="true" />
                                    </a>
                                @endif
                            </div>
                            <x-ui.button type="submit" variant="secondary" size="md" class="shrink-0">
                                Cari
                            </x-ui.button>
                        </form>
                    </search>
                </div>

                {{-- Tab Filter Status --}}
                <x-ui.tabs variant="segmented" aria-label="Filter status pengaduan" class="mt-4 grid! w-full grid-cols-2 sm:inline-flex! sm:w-auto">
                    @foreach ($statusTabs as $statusVal => $tab)
                        @php
                            $tabHref = $statusVal === ''
                                ? route($currentRouteName, array_filter(['search' => $searchQuery]))
                                : route($currentRouteName, array_filter(['status' => $statusVal, 'search' => $searchQuery]));
                            $isTabActive = $statusVal === ''
                                ? empty($currentStatus)
                                : $currentStatus === $statusVal;
                        @endphp
                        <x-ui.tab
                            :href="$tabHref"
                            :active="$isTabActive"
                            :badge="$tab['count']"
                            class="w-full justify-center text-xs sm:w-auto sm:text-sm"
                        >
                            {{ $tab['label'] }}
                        </x-ui.tab>
                    @endforeach
                </x-ui.tabs>
            </div>

            @if ($complaints->isEmpty())
                <div class="p-8 text-center sm:p-12">
                    <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                        <x-lucide-inbox class="size-7" aria-hidden="true" />
                    </div>
                    <h3 class="mt-4 text-sm font-bold text-slate-900 sm:text-base">Tidak ada pengaduan ditemukan</h3>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">
                        @if ($hasFilters)
                            Tidak ada tiket komplain yang cocok dengan kriteria filter atau pencarian Anda.
                        @else
                            Belum ada pengaduan kendala yang diajukan oleh pelanggan saat ini.
                        @endif
                    </p>
                    @if ($hasFilters)
                        <div class="mt-4">
                            <x-ui.button :href="route($currentRouteName)" variant="secondary" size="sm">
                                Bersihkan Filter
                            </x-ui.button>
                        </div>
                    @endif
                </div>
            @else
                {{-- Tabel Desktop (>=xl) --}}
                <div
                    tabindex="0"
                    role="region"
                    aria-labelledby="complaints-table-heading"
                    class="hidden overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 xl:block"
                >
                    <table class="w-full text-left text-sm">
                        <caption class="sr-only">Daftar pengaduan pelanggan</caption>
                        <thead class="border-b border-slate-200/80 bg-slate-50/75 text-xs font-bold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th scope="col" class="py-3.5 pl-5 pr-3">Kode Tiket</th>
                                <th scope="col" class="px-3 py-3.5">Pelanggan &amp; Nota</th>
                                <th scope="col" class="px-3 py-3.5">Kendala / Keluhan</th>
                                <th scope="col" class="px-3 py-3.5">Batas SLA</th>
                                <th scope="col" class="px-3 py-3.5">Status</th>
                                <th scope="col" class="py-3.5 pl-3 pr-5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach ($complaints as $complaint)
                                @php
                                    $isOverdue = $complaint->status !== 'Selesai' && $complaint->deadline_at->isPast();
                                    $showRoute = route("{$routePrefix}.complaints.show", $complaint);
                                @endphp
                                <tr class="cursor-pointer transition hover:bg-brand-50/30" @click="openComplaintSheet({{ $complaint->id }})">
                                    <td class="whitespace-nowrap py-4 pl-5 pr-3">
                                        <div class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                @click.stop="openComplaintSheet({{ $complaint->id }})"
                                                class="rounded text-left font-mono font-bold text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                            >
                                                {{ $complaint->complaint_code }}
                                            </button>
                                            @if ($complaint->photo_path)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600" title="Memiliki lampiran foto">
                                                    <x-lucide-camera class="size-3" aria-hidden="true" />
                                                    <span>Foto</span>
                                                </span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $complaint->created_at->translatedFormat('d M Y, H:i') }}</p>
                                    </td>

                                    <td class="max-w-[200px] px-3 py-4">
                                        <p class="truncate font-semibold text-slate-900">{{ $complaint->transaction?->customer?->name ?? 'Pelanggan Umum' }}</p>
                                        <p class="font-mono text-xs font-medium text-brand-700">
                                            {{ $complaint->transaction?->transaction_code ?? '-' }}
                                        </p>
                                    </td>

                                    <td class="max-w-[260px] px-3 py-4">
                                        <p class="truncate font-semibold text-slate-900">{{ $complaint->subject }}</p>
                                        <p class="mt-0.5 line-clamp-1 text-xs text-slate-500">{{ $complaint->description }}</p>
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-4">
                                        <div class="flex items-center gap-1.5">
                                            <span @class([
                                                'font-medium',
                                                'font-semibold text-rose-700' => $isOverdue,
                                                'text-slate-700' => ! $isOverdue,
                                            ])>
                                                {{ $complaint->deadline_at->translatedFormat('d M Y') }}
                                            </span>
                                            @if ($isOverdue)
                                                <x-ui.badge tone="danger" size="xs">Terlambat</x-ui.badge>
                                            @endif
                                        </div>
                                        <p class="text-xs text-slate-500">{{ $complaint->deadline_at->diffForHumans() }}</p>
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-4">
                                        @if ($complaint->status === 'Menunggu')
                                            <x-ui.badge tone="warning" size="sm" dot>Menunggu</x-ui.badge>
                                        @elseif ($complaint->status === 'Diproses')
                                            <x-ui.badge tone="info" size="sm" dot pulse>Diproses</x-ui.badge>
                                        @else
                                            <x-ui.badge tone="success" size="sm" dot>Selesai</x-ui.badge>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap py-4 pl-3 pr-5 text-right" @click.stop>
                                        <x-ui.button
                                            :href="$showRoute"
                                            size="row"
                                            @click.stop.prevent="openComplaintSheet({{ $complaint->id }})"
                                        >
                                            <span>Tindak Lanjuti</span>
                                            <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                                        </x-ui.button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Kartu Mobile & Tablet (<xl) --}}
                <div class="divide-y divide-slate-100 xl:hidden">
                    @foreach ($complaints as $complaint)
                        @php
                            $isOverdue = $complaint->status !== 'Selesai' && $complaint->deadline_at->isPast();
                            $showRoute = route("{$routePrefix}.complaints.show", $complaint);
                        @endphp
                        <div
                            class="cursor-pointer space-y-3 p-4 transition-colors hover:bg-brand-50/30 sm:p-5"
                            @click="openComplaintSheet({{ $complaint->id }})"
                        >
                            {{-- Baris 1: Kode Tiket, Lampiran Foto & Badge Status --}}
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button
                                            type="button"
                                            @click.stop="openComplaintSheet({{ $complaint->id }})"
                                            class="rounded text-left font-mono text-sm font-bold tracking-tight text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                        >
                                            {{ $complaint->complaint_code }}
                                        </button>
                                        @if ($complaint->photo_path)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">
                                                <x-lucide-camera class="size-3" aria-hidden="true" />
                                                <span>Foto</span>
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $complaint->created_at->translatedFormat('d M Y, H:i') }}
                                    </p>
                                </div>

                                <div class="shrink-0">
                                    @if ($complaint->status === 'Menunggu')
                                        <x-ui.badge tone="warning" size="sm" dot>Menunggu</x-ui.badge>
                                    @elseif ($complaint->status === 'Diproses')
                                        <x-ui.badge tone="info" size="sm" dot pulse>Diproses</x-ui.badge>
                                    @else
                                        <x-ui.badge tone="success" size="sm" dot>Selesai</x-ui.badge>
                                    @endif
                                </div>
                            </div>

                            {{-- Baris 2: Subjek & Ringkasan Kendala --}}
                            <div class="min-w-0">
                                <p class="line-clamp-1 text-sm font-bold text-slate-900">{{ $complaint->subject }}</p>
                                <p class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-slate-600">{{ $complaint->description }}</p>
                            </div>

                            {{-- Baris 3: Pelanggan & Nomor Nota --}}
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-slate-50/80 px-3 py-2 text-xs">
                                <span class="min-w-0 truncate font-semibold text-slate-800">
                                    {{ $complaint->transaction?->customer?->name ?? 'Pelanggan Umum' }}
                                </span>
                                <span class="shrink-0 font-mono font-bold text-brand-700">
                                    {{ $complaint->transaction?->transaction_code ?? '-' }}
                                </span>
                            </div>

                            {{-- Baris 4: Batas SLA & Tombol Aksi --}}
                            <div class="flex items-center justify-between gap-3 border-t border-slate-100 pt-3" @click.stop>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                        <span class="text-slate-500">Batas SLA:</span>
                                        <span @class([
                                            'font-semibold',
                                            'text-rose-700' => $isOverdue,
                                            'text-slate-800' => ! $isOverdue,
                                        ])>
                                            {{ $complaint->deadline_at->translatedFormat('d M Y') }}
                                        </span>
                                        @if ($isOverdue)
                                            <x-ui.badge tone="danger" size="xs">Terlambat</x-ui.badge>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $complaint->deadline_at->diffForHumans() }}</p>
                                </div>

                                <x-ui.button
                                    :href="$showRoute"
                                    size="sm"
                                    @click.stop.prevent="openComplaintSheet({{ $complaint->id }})"
                                    class="min-h-10 pointer-coarse:min-h-11 shrink-0 whitespace-nowrap"
                                >
                                    <span>Tindak Lanjuti</span>
                                    <x-lucide-arrow-right class="size-3.5 shrink-0" aria-hidden="true" />
                                </x-ui.button>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Pagination --}}
                @if ($complaints->hasPages())
                    <div class="border-t border-slate-100 bg-slate-50/50 px-4 py-3.5 sm:px-5">
                        {{ $complaints->links() }}
                    </div>
                @endif
            @endif
        </div>

        {{-- Slide-Over Sheet Drawer: Tindak Lanjut Pengaduan --}}
        <x-ui.sheet show="sheetOpen" maxWidth="xl">
            <x-slot:header>
                <div class="flex w-full flex-wrap items-center justify-between gap-2 pr-2">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-base font-bold tracking-tight text-slate-900" x-text="selectedComplaint?.complaint_code"></span>
                            <template x-if="selectedComplaint?.status === 'Menunggu'">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-600/25">
                                    <span class="size-1.5 rounded-full bg-amber-500"></span>
                                    Menunggu
                                </span>
                            </template>
                            <template x-if="selectedComplaint?.status === 'Diproses'">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-700 ring-1 ring-inset ring-sky-700/20">
                                    <span class="size-1.5 rounded-full bg-sky-500 motion-safe:animate-pulse"></span>
                                    Diproses
                                </span>
                            </template>
                            <template x-if="selectedComplaint?.status === 'Selesai'">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                    Selesai
                                </span>
                            </template>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500" x-text="'Diajukan: ' + (selectedComplaint?.created_at_formatted || '-')"></p>
                    </div>

                    <div class="shrink-0 text-right">
                        <span
                            class="inline-flex items-center text-xs font-semibold"
                            :class="selectedComplaint?.is_overdue ? 'text-rose-700' : 'text-slate-600'"
                            x-text="selectedComplaint?.is_overdue ? 'Melewati SLA' : selectedComplaint?.deadline_human"
                        ></span>
                    </div>
                </div>
            </x-slot:header>

            <div class="space-y-5 text-sm">
                {{-- 1. Kartu Detail Keluhan --}}
                <div class="space-y-3.5 rounded-2xl border border-slate-200 bg-white p-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Subjek Keluhan</span>
                        <h3 class="mt-1 text-base font-bold text-slate-900" x-text="selectedComplaint?.subject"></h3>
                    </div>

                    <div class="border-t border-slate-100 pt-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Uraian Masalah / Kendala</span>
                        <p class="mt-1 whitespace-pre-line leading-relaxed text-slate-700" x-text="selectedComplaint?.description"></p>
                    </div>

                    {{-- Bukti Foto Lampiran --}}
                    <template x-if="selectedComplaint?.photo_url">
                        <div class="border-t border-slate-100 pt-3">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Bukti Foto Kendala</span>
                                <a
                                    :href="selectedComplaint?.photo_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                >
                                    <x-lucide-zoom-in class="size-3.5" aria-hidden="true" />
                                    <span>Lihat Ukuran Penuh</span>
                                </a>
                            </div>
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
                                <a x-show="!photoError" :href="selectedComplaint?.photo_url" target="_blank" rel="noopener noreferrer" class="block">
                                    <img
                                        :src="selectedComplaint?.photo_url"
                                        alt="Foto Bukti Komplain"
                                        x-on:error="photoError = true"
                                        x-on:load="photoError = false"
                                        class="mx-auto max-h-72 w-full object-contain"
                                    >
                                </a>
                                <div x-show="photoError" x-cloak class="flex flex-col items-center justify-center gap-2 px-4 py-8 text-center">
                                    <x-lucide-image-off class="size-6 text-slate-500" aria-hidden="true" />
                                    <p class="text-xs font-medium text-slate-600">Pratinjau foto tidak dapat dimuat di browser.</p>
                                    <a
                                        :href="selectedComplaint?.photo_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    >
                                        <span>Buka Berkas Foto</span>
                                        <x-lucide-external-link class="size-3.5" aria-hidden="true" />
                                    </a>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- 2. Kartu Rincian Transaksi Terkait --}}
                <div class="space-y-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Nota Transaksi Terkait</span>
                        <template x-if="selectedComplaint?.pos_url">
                            <a
                                :href="selectedComplaint?.pos_url"
                                class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-brand-700 transition hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                            >
                                <span>Buka Nota POS</span>
                                <x-lucide-external-link class="size-3.5" aria-hidden="true" />
                            </a>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 text-xs sm:grid-cols-2">
                        <div class="rounded-xl border border-slate-200/80 bg-white p-2.5">
                            <span class="block font-medium text-slate-500">Nomor Nota</span>
                            <span class="mt-0.5 block font-mono text-sm font-bold text-slate-900" x-text="selectedComplaint?.transaction_code"></span>
                        </div>
                        <div class="rounded-xl border border-slate-200/80 bg-white p-2.5">
                            <span class="block font-medium text-slate-500">Status Cucian</span>
                            <span class="mt-0.5 block text-sm font-semibold text-slate-800" x-text="selectedComplaint?.transaction_status"></span>
                        </div>
                        <div class="min-w-0 rounded-xl border border-slate-200/80 bg-white p-2.5">
                            <span class="block font-medium text-slate-500">Pelanggan</span>
                            <span class="mt-0.5 block truncate font-semibold text-slate-900" x-text="selectedComplaint?.customer_name"></span>
                        </div>
                        <div class="min-w-0 rounded-xl border border-slate-200/80 bg-white p-2.5">
                            <span class="block font-medium text-slate-500">No. Telepon / WA</span>
                            <span class="mt-0.5 block break-all font-mono text-slate-800" x-text="selectedComplaint?.customer_phone"></span>
                        </div>
                    </div>

                    <template x-if="selectedComplaint?.transaction_details?.length > 0">
                        <div class="border-t border-slate-200/80 pt-2.5">
                            <span class="mb-1.5 block text-xs font-medium text-slate-500">Layanan Cucian:</span>
                            <div class="space-y-1">
                                <template x-for="(item, idx) in selectedComplaint?.transaction_details" :key="idx">
                                    <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-white px-2.5 py-1.5 text-xs">
                                        <span class="min-w-0 truncate font-medium text-slate-800" x-text="item.name"></span>
                                        <span class="shrink-0 font-mono text-slate-600" x-text="item.qty + ' ' + item.unit"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- 3. Formulir Tindak Lanjut & Tanggapan --}}
                <div class="space-y-3.5 rounded-2xl border border-brand-200/80 bg-brand-50/30 p-4">
                    <div>
                        <h4 class="text-sm font-bold tracking-tight text-slate-900">Formulir Tindak Lanjut &amp; Solusi</h4>
                        <p class="mt-0.5 text-xs text-slate-600">Perbarui status dan berikan pesan penjelasan untuk pelanggan.</p>
                    </div>

                    <form
                        :action="selectedComplaint?.update_url"
                        method="POST"
                        class="space-y-3.5"
                        @submit="isSubmitting = true"
                    >
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="drawer_status" class="mb-1.5 block text-xs font-bold text-slate-700">
                                Status Penanganan <span class="text-rose-600" aria-hidden="true">*</span>
                            </label>
                            <select
                                id="drawer_status"
                                name="status"
                                x-model="statusValue"
                                required
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-3.5 pr-8 text-base font-semibold text-slate-800 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            >
                                <option value="Menunggu">Menunggu Tindak Lanjut</option>
                                <option value="Diproses">Sedang Diproses</option>
                                <option value="Selesai">Selesai Ditangani</option>
                            </select>
                        </div>

                        <div>
                            <label for="drawer_response" class="mb-1.5 block text-xs font-bold text-slate-700">
                                Tanggapan / Solusi untuk Pelanggan
                                <span x-show="statusValue === 'Selesai'" x-cloak class="text-rose-600" aria-hidden="true">*</span>
                            </label>
                            <textarea
                                id="drawer_response"
                                name="response"
                                x-model="responseValue"
                                :required="statusValue === 'Selesai'"
                                rows="4"
                                @keydown.ctrl.enter="submitWithShortcut($event)"
                                @keydown.meta.enter="submitWithShortcut($event)"
                                placeholder="Contoh: Kami telah memeriksa pakaian Anda dan akan melakukan pencucian ulang gratis..."
                                class="w-full resize-y rounded-xl border border-slate-300 bg-white p-3 text-base text-slate-800 transition placeholder:text-slate-500 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            ></textarea>
                            <p class="mt-1 text-xs text-slate-500">Tanggapan tampil di dashboard pelanggan (wajib diisi saat status Selesai). Tekan Ctrl+Enter untuk langsung menyimpan.</p>
                        </div>

                        <x-ui.button
                            type="submit"
                            x-bind:disabled="isSubmitting"
                            class="w-full"
                        >
                            <template x-if="isSubmitting">
                                <x-lucide-loader-2 class="size-4 animate-spin text-white" aria-hidden="true" />
                            </template>
                            <template x-if="!isSubmitting">
                                <x-lucide-send class="size-4 text-white" aria-hidden="true" />
                            </template>
                            <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan Tindak Lanjut'">Simpan Tindak Lanjut</span>
                        </x-ui.button>
                    </form>
                </div>
            </div>

            <x-slot:footer>
                <div class="flex w-full items-center justify-between gap-3">
                    <a
                        :href="selectedComplaint?.show_url"
                        class="inline-flex min-h-10 pointer-coarse:min-h-11 items-center gap-1.5 rounded-lg px-2 text-xs font-semibold text-slate-600 transition hover:text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                    >
                        <x-lucide-external-link class="size-3.5 text-slate-500" aria-hidden="true" />
                        <span>Buka Halaman Penuh</span>
                    </a>

                    <x-ui.button
                        type="button"
                        variant="secondary"
                        size="sm"
                        @click="closeComplaintSheet()"
                        class="min-h-10 pointer-coarse:min-h-11"
                    >
                        Tutup
                    </x-ui.button>
                </div>
            </x-slot:footer>
        </x-ui.sheet>
    </div>
</x-layouts::app>
