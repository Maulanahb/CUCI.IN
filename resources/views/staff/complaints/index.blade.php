@php
    $currentStatus = request('status');
    $searchQuery = trim((string) request('search'));
    $hasFilters = $searchQuery !== '' || filled($currentStatus);
    $sortParams = ['sort' => $sort, 'dir' => $direction];
    $routePrefix = request()->routeIs('admin.*') ? 'admin' : 'staff';
    $currentRouteName = request()->route()?->getName() ?? "{$routePrefix}.complaints.index";

    $statusTabs = [
        '' => ['label' => 'Semua', 'count' => $stats['total']],
        'Menunggu' => ['label' => 'Menunggu', 'count' => $stats['pending']],
        'Diproses' => ['label' => 'Sedang Diproses', 'count' => $stats['in_progress']],
        'Selesai' => ['label' => 'Selesai', 'count' => $stats['resolved']],
    ];
@endphp

<x-layouts::app title="Kelola Pengaduan Pelanggan">
    <div class="space-y-6">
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

        {{-- Daftar Tiket Pengaduan --}}
        <div class="@container overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <h2 id="complaints-table-heading" class="sr-only">Daftar Tiket Pengaduan</h2>
            <div class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-3">
                <x-ui.tabs variant="segmented" aria-label="Filter status pengaduan" class="grid! w-full p-0.75! grid-cols-2 @xl:inline-flex! @xl:w-auto">
                    @foreach ($statusTabs as $statusVal => $tab)
                        @php
                            $tabHref = route($currentRouteName, array_filter(['status' => $statusVal, 'search' => $searchQuery] + $sortParams));
                            $isTabActive = $statusVal === ''
                                ? empty($currentStatus)
                                : $currentStatus === $statusVal;
                        @endphp
                        <x-ui.tab
                            :href="$tabHref"
                            :active="$isTabActive"
                            :badge="$tab['count']"
                            class="min-h-8! pointer-coarse:min-h-11! w-full justify-center px-2! py-1! text-xs @xl:w-auto @xl:text-sm"
                        >
                            {{ $tab['label'] }}
                        </x-ui.tab>
                    @endforeach
                </x-ui.tabs>

                <search class="min-w-0 flex-[1_1_22rem]">
                    <form method="GET" action="{{ route($currentRouteName) }}" class="flex items-center gap-2" novalidate>
                        @if ($sort && $direction)
                            <input type="hidden" name="sort" value="{{ $sort }}">
                            <input type="hidden" name="dir" value="{{ $direction }}">
                        @endif
                        @if ($currentStatus)
                            <input type="hidden" name="status" value="{{ $currentStatus }}">
                        @endif
                        <div class="relative min-w-0 flex-1">
                            <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                            <input
                                type="search"
                                name="search"
                                aria-label="Cari kode tiket, subjek, nota, atau nama pelanggan"
                                value="{{ $searchQuery }}"
                                spellcheck="false"
                                autocomplete="off"
                                enterkeyhint="search"
                                placeholder="Cari tiket, nota, nama..."
                                class="h-10 pointer-coarse:h-11 w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50/70 pl-9 {{ $searchQuery !== '' ? 'pr-11' : 'pr-3' }} text-sm text-slate-800 transition-colors placeholder:text-slate-500 hover:border-slate-300 hover:bg-white focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                            >
                            @if ($searchQuery !== '')
                                <a
                                    href="{{ route($currentRouteName, array_filter(['status' => $currentStatus] + $sortParams)) }}"
                                    class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
                                    data-tooltip="Hapus pencarian"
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
                        @if ($hasFilters || $sort)
                            <x-ui.button :href="route($currentRouteName)" variant="secondary" size="md" class="h-10! pointer-coarse:h-11! shrink-0 px-3!" data-tooltip="Reset semua filter">
                                <x-lucide-rotate-ccw class="size-4 shrink-0" aria-hidden="true" />
                                <span class="sr-only @5xl:not-sr-only">Reset</span>
                            </x-ui.button>
                        @endif
                    </form>
                </search>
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
                                <x-ui.sort-header column="code" label="Kode Tiket" :sort="$sort" :direction="$direction" class="py-3.5 pl-5 pr-3" />
                                <th scope="col" class="px-3 py-3.5">Pelanggan &amp; Nota</th>
                                <th scope="col" class="px-3 py-3.5">Kendala / Keluhan</th>
                                <x-ui.sort-header column="deadline" label="Batas SLA" :sort="$sort" :direction="$direction" class="px-3 py-3.5" />
                                <x-ui.sort-header column="status" label="Status" :sort="$sort" :direction="$direction" class="py-3.5 pl-3 pr-5" />
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach ($complaints as $complaint)
                                @php
                                    $isOverdue = $complaint->status !== 'Selesai' && $complaint->deadline_at->isPast();
                                    $rowActionLabel = $complaint->status === 'Selesai' ? 'Lihat' : 'Tindak Lanjuti';
                                @endphp
                                <tr data-detail-row class="cursor-pointer transition hover:bg-brand-50/30">
                                    <td class="whitespace-nowrap py-4 pl-5 pr-3">
                                        <div class="flex items-center gap-2">
                                            <a
                                                data-detail-link
                                                href="{{ route($routePrefix . '.complaints.show', $complaint) }}"
                                                aria-label="{{ $rowActionLabel }} pengaduan {{ $complaint->complaint_code }}"
                                                data-tooltip="{{ $rowActionLabel }}"
                                                class="rounded text-left font-mono font-bold text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                            >
                                                {{ $complaint->complaint_code }}
                                            </a>
                                            @if ($complaint->photo_path)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600" data-tooltip="Memiliki lampiran foto">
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

                                    <td class="whitespace-nowrap py-4 pl-3 pr-5">
                                        @if ($complaint->status === 'Menunggu')
                                            <x-ui.badge tone="warning" size="sm" dot>Menunggu</x-ui.badge>
                                        @elseif ($complaint->status === 'Diproses')
                                            <x-ui.badge tone="info" size="sm" dot pulse>Sedang Diproses</x-ui.badge>
                                        @else
                                            <x-ui.badge tone="success" size="sm" dot>Selesai</x-ui.badge>
                                        @endif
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
                            $rowActionLabel = $complaint->status === 'Selesai' ? 'Lihat' : 'Tindak Lanjuti';
                        @endphp
                        <div
                            data-detail-row class="cursor-pointer space-y-3 p-4 transition-colors hover:bg-brand-50/30 sm:p-5"
                        >
                            {{-- Baris 1: Kode Tiket, Lampiran Foto & Badge Status --}}
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a
                                            data-detail-link
                                            href="{{ route($routePrefix . '.complaints.show', $complaint) }}"
                                            aria-label="{{ $rowActionLabel }} pengaduan {{ $complaint->complaint_code }}"
                                            data-tooltip="{{ $rowActionLabel }}"
                                            class="rounded text-left font-mono text-sm font-bold tracking-tight text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                        >
                                            {{ $complaint->complaint_code }}
                                        </a>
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
                                        <x-ui.badge tone="info" size="sm" dot pulse>Sedang Diproses</x-ui.badge>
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

                            {{-- Baris 4: Batas SLA --}}
                            <div class="border-t border-slate-100 pt-3">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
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
                                    <span class="text-slate-500">{{ $complaint->deadline_at->diffForHumans() }}</span>
                                </div>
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


    </div>
</x-layouts::app>
