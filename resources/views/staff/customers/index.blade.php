@php
    $currentRoutePrefix = $routePrefix ?? (request()->routeIs('admin.*') ? 'admin' : 'staff');
@endphp

<x-layouts::app title="Data Pelanggan">
    <div
        class="space-y-6"
        x-data="customerManager({{ Js::from($customersPayloadMap) }}, @js($autoOpenCustomerId))"
    >
        {{-- Sub-deskripsi & Aksi Utama Halaman --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Data pelanggan</h1>
                <p class="mt-2 text-sm text-slate-600">Kontak pelanggan dan riwayat cucian dalam satu daftar.</p>
            </div>

            <x-ui.button
                type="button"
                @click="openCreate()"
                class="w-full shrink-0 whitespace-nowrap sm:w-auto"
            >
                <x-lucide-user-plus class="size-4 shrink-0" aria-hidden="true" />
                <span>Tambah Pelanggan</span>
            </x-ui.button>
        </div>

        {{-- Pesan Error Validasi --}}
        @if ($errors->any())
            <x-ui.alert variant="destructive" title="Terjadi kendala saat memproses data pelanggan:" dismissible>
                <ul class="list-inside list-disc space-y-0.5 pl-1 text-sm font-normal">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <section aria-label="Ringkasan pelanggan" class="grid grid-cols-2 overflow-hidden rounded-2xl border border-slate-200 bg-white lg:grid-cols-4">
            <div class="border-b border-r border-slate-200 p-4 sm:p-5 lg:border-b-0 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Total pelanggan</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900 sm:mt-4 sm:text-3xl">{{ $totalCustomersCount }}</p>
                <p class="mt-2 text-xs text-slate-500">Kontak terdaftar</p>
            </div>
            <div class="border-b border-slate-200 p-4 sm:p-5 lg:border-b-0 lg:border-r lg:p-6">
                <p class="text-sm font-medium text-slate-600">Sedang proses</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-amber-800 sm:mt-4 sm:text-3xl">{{ $counts['processing'] }}</p>
                <p class="mt-2 text-xs text-slate-500">Sedang dicuci / disetrika</p>
            </div>
            <div class="border-r border-slate-200 p-4 sm:p-5 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Siap diambil</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-emerald-700 sm:mt-4 sm:text-3xl">{{ $counts['ready'] }}</p>
                <p class="mt-2 text-xs text-slate-500">Selesai di rak simpan</p>
            </div>
            <div class="p-4 sm:p-5 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Sudah diambil</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900 sm:mt-4 sm:text-3xl">{{ $counts['completed'] }}</p>
                <p class="mt-2 text-xs text-slate-500">Cucian sudah diserahkan</p>
            </div>
        </section>

        {{-- TABEL UTAMA PELANGGAN --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            {{-- Header Tabel & Kontrol Pencarian / Filter --}}
            <div class="border-b border-slate-100 p-4 sm:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 id="customers-table-heading" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Daftar Pelanggan Laundry</h2>
                        <p class="text-xs text-slate-500 sm:text-sm">Klik baris pelanggan untuk membuka riwayat nota dan kelola data di panel samping.</p>
                    </div>

                    {{-- Search Input Form --}}
                    <search class="block w-full shrink-0 sm:w-72">
                        <form method="GET" action="{{ route("{$currentRoutePrefix}.customers.index") }}">
                            @if ($statusFilter !== 'all')
                                <input type="hidden" name="status" value="{{ $statusFilter }}">
                            @endif
                            <div class="relative">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                                    <x-lucide-search class="size-4" aria-hidden="true" />
                                </div>
                                <input
                                    type="search"
                                    name="q"
                                    aria-label="Cari pelanggan berdasarkan nama, telepon, atau alamat"
                                    value="{{ $search }}"
                                    spellcheck="false"
                                    autocomplete="off"
                                    enterkeyhint="search"
                                    placeholder="Cari nama, telepon, alamat..."
                                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 {{ $search !== '' ? 'pr-11' : 'pr-4' }} text-base text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                >
                                @if ($search !== '')
                                    <a
                                        href="{{ route("{$currentRoutePrefix}.customers.index", ['status' => $statusFilter]) }}"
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

                {{-- Tab Filter Status --}}
                <x-ui.tabs variant="segmented" class="mt-4 grid! w-full grid-cols-2 sm:inline-flex! sm:w-auto" aria-label="Filter pelanggan">
                    <x-ui.tab
                        variant="segmented"
                        class="w-full justify-center text-xs sm:w-auto sm:text-sm"
                        :href="route($currentRoutePrefix . '.customers.index', array_filter(['q' => $search, 'status' => 'all']))"
                        :active="$statusFilter === 'all'"
                        :badge="$counts['all']"
                    >
                        Semua
                    </x-ui.tab>
                    <x-ui.tab
                        variant="segmented"
                        class="w-full justify-center text-xs sm:w-auto sm:text-sm"
                        :href="route($currentRoutePrefix . '.customers.index', array_filter(['q' => $search, 'status' => 'processing']))"
                        :active="$statusFilter === 'processing'"
                        :badge="$counts['processing']"
                    >
                        Sedang Proses
                    </x-ui.tab>
                    <x-ui.tab
                        variant="segmented"
                        class="w-full justify-center text-xs sm:w-auto sm:text-sm"
                        :href="route($currentRoutePrefix . '.customers.index', array_filter(['q' => $search, 'status' => 'ready']))"
                        :active="$statusFilter === 'ready'"
                        :badge="$counts['ready']"
                    >
                        Siap Diambil
                    </x-ui.tab>
                    <x-ui.tab
                        variant="segmented"
                        class="w-full justify-center text-xs sm:w-auto sm:text-sm"
                        :href="route($currentRoutePrefix . '.customers.index', array_filter(['q' => $search, 'status' => 'completed']))"
                        :active="$statusFilter === 'completed'"
                        :badge="$counts['completed']"
                    >
                        Selesai
                    </x-ui.tab>
                </x-ui.tabs>
            </div>

            {{-- Desktop Table View (>=xl) --}}
            <div
                tabindex="0"
                role="region"
                aria-labelledby="customers-table-heading"
                class="hidden overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 xl:block"
            >
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Daftar pelanggan laundry terdaftar</caption>
                    <thead class="border-b border-slate-200/80 bg-slate-50/75 text-xs font-bold uppercase tracking-wider text-slate-600">
                        <tr>
                            <th scope="col" class="px-4 py-3">Pelanggan</th>
                            <th scope="col" class="px-4 py-3">Kontak / WhatsApp</th>
                            <th scope="col" class="px-4 py-3">Alamat Domisili</th>
                            <th scope="col" class="px-4 py-3">Total Nota</th>
                            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($customers as $customer)
                            @php
                                $cData = $customersPayloadMap[$customer->id] ?? null;
                            @endphp
                            <tr
                                @click="openDetail({{ $customer->id }})"
                                class="group cursor-pointer transition hover:bg-brand-50/30"
                            >
                                {{-- Pelanggan --}}
                                <td class="px-4 py-3.5">
                                    <div class="flex min-w-0 max-w-[230px] items-center gap-3">
                                        <div class="flex size-9 shrink-0 items-center justify-center rounded-xl border border-brand-200/60 bg-brand-50 font-mono text-xs font-bold text-brand-800">
                                            {{ $cData['initials'] ?? 'CU' }}
                                        </div>
                                        <div class="min-w-0">
                                            <button
                                                type="button"
                                                @click.stop="openDetail({{ $customer->id }})"
                                                class="block max-w-full truncate rounded text-left font-bold text-slate-900 transition hover:text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                            >
                                                {{ $customer->name }}
                                            </button>
                                            <p class="mt-0.5 text-xs text-slate-500">
                                                Terdaftar {{ $cData['registered_at'] ?? '-' }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                {{-- Kontak --}}
                                <td class="whitespace-nowrap px-4 py-3.5" @click.stop>
                                    @if ($customer->phone)
                                        <a
                                            href="{{ $customer->whatsapp_url }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="group/wa inline-flex items-center gap-1.5 rounded font-mono text-sm font-bold tabular-nums text-slate-800 transition hover:text-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                            title="Buka obrolan WhatsApp ke {{ $customer->name }}"
                                        >
                                            <x-lucide-message-circle class="size-3.5 shrink-0 text-emerald-600" aria-hidden="true" />
                                            <span class="underline-offset-2 group-hover/wa:underline">{{ $customer->phone }}</span>
                                        </a>
                                    @else
                                        <span class="font-mono text-slate-500">-</span>
                                    @endif
                                </td>

                                {{-- Alamat --}}
                                <td class="px-4 py-3.5">
                                    <span class="line-clamp-1 max-w-[210px] text-slate-600" title="{{ $customer->address ?: '-' }}">
                                        {{ $customer->address ?: '-' }}
                                    </span>
                                </td>

                                {{-- Total Nota & Status --}}
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="flex items-center gap-1.5">
                                        @if ($customer->transactions_count > 0)
                                            <span class="inline-flex items-center gap-1 rounded-md border border-sky-200/80 bg-sky-50 px-2 py-0.5 font-mono text-xs font-bold tabular-nums text-sky-800">
                                                {{ $customer->transactions_count }} Nota
                                            </span>
                                            @if ($customer->transactions_count >= 10)
                                                <span class="inline-flex items-center gap-1 rounded-md border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-xs font-bold text-amber-800" title="Pelanggan loyal (>=10 transaksi)">
                                                    <x-lucide-crown class="size-3 shrink-0 text-amber-600" aria-hidden="true" />
                                                    <span>Loyal</span>
                                                </span>
                                            @endif
                                        @else
                                            <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-500">
                                                Belum Ada Nota
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Aksi Tombol --}}
                                <td class="whitespace-nowrap px-4 py-3.5 text-right" @click.stop>
                                    <div class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-slate-100/60 p-0.5">
                                        <button
                                            type="button"
                                            @click="openDetail({{ $customer->id }})"
                                            class="group/act inline-flex min-h-9 pointer-coarse:min-h-11 items-center justify-center gap-1 rounded-lg border border-brand-200/80 bg-brand-50/90 px-2.5 py-1 text-xs font-bold text-brand-800 transition hover:border-brand-700 hover:bg-brand-700 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                            title="Buka panel profil dan riwayat cucian"
                                        >
                                            <x-lucide-eye class="size-3.5 text-brand-700 transition-colors group-hover/act:text-white" aria-hidden="true" />
                                            <span>Detail</span>
                                        </button>

                                        <button
                                            type="button"
                                            @click="openEdit({{ $customer->id }})"
                                            class="group/act inline-flex min-h-9 pointer-coarse:min-h-11 items-center justify-center gap-1 rounded-lg border border-amber-200/80 bg-amber-50/90 px-2.5 py-1 text-xs font-bold text-amber-900 transition hover:border-amber-700 hover:bg-amber-700 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                            title="Edit data kontak dan alamat domisili"
                                        >
                                            <x-lucide-pencil class="size-3.5 text-amber-700 transition-colors group-hover/act:text-white" aria-hidden="true" />
                                            <span>Edit</span>
                                        </button>

                                        @if ($customer->transactions_count === 0)
                                            <button
                                                type="button"
                                                @click="openDelete({{ json_encode($cData) }})"
                                                class="group/act inline-flex min-h-9 pointer-coarse:min-h-11 w-[78px] items-center justify-center gap-1 rounded-lg border border-rose-200/80 bg-rose-50/90 px-2 py-1 text-xs font-bold text-rose-900 transition hover:border-rose-600 hover:bg-rose-600 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 cursor-pointer"
                                                title="Hapus pelanggan (hanya diperbolehkan untuk yang belum memiliki riwayat transaksi)"
                                            >
                                                <x-lucide-trash-2 class="size-3.5 text-rose-700 transition-colors group-hover/act:text-white" aria-hidden="true" />
                                                <span>Hapus</span>
                                            </button>
                                        @else
                                            <span
                                                class="inline-flex min-h-9 w-[78px] cursor-not-allowed select-none items-center justify-center gap-1 rounded-lg border border-slate-200 bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-500"
                                                title="Terkunci: Pelanggan memiliki riwayat transaksi aktif/selesai"
                                            >
                                                <x-lucide-lock class="size-3.5 text-slate-500" aria-hidden="true" />
                                                <span>Terkunci</span>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-slate-500">
                                    <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                                        <x-lucide-users class="size-6" aria-hidden="true" />
                                    </div>
                                    <p class="mt-3 text-sm font-bold text-slate-800">Tidak ada pelanggan ditemukan</p>
                                    <p class="mt-0.5 text-sm text-slate-500">
                                        @if ($search !== '')
                                            Tidak ada hasil untuk kata kunci "{{ $search }}". Coba periksa ejaan nama atau nomor telepon.
                                        @else
                                            Belum ada pelanggan terdaftar dalam filter ini.
                                        @endif
                                    </p>
                                    <button
                                        type="button"
                                        @click="openCreate()"
                                        class="mt-4 inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-brand-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                    >
                                        <x-lucide-user-plus class="size-4" aria-hidden="true" />
                                        <span>Daftarkan Pelanggan Baru</span>
                                    </button>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile & Tablet Card List View (<xl) --}}
            <div class="divide-y divide-slate-100 xl:hidden">
                @forelse ($customers as $customer)
                    @php
                        $cData = $customersPayloadMap[$customer->id] ?? null;
                    @endphp
                    <div
                        @click="openDetail({{ $customer->id }})"
                        class="cursor-pointer space-y-3 p-4 transition hover:bg-brand-50/30 sm:p-5"
                    >
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex min-w-0 flex-1 items-center gap-3">
                                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-brand-200/60 bg-brand-50 font-mono text-sm font-bold text-brand-800">
                                    {{ $cData['initials'] ?? 'CU' }}
                                </div>
                                <div class="min-w-0">
                                    <button
                                        type="button"
                                        @click.stop="openDetail({{ $customer->id }})"
                                        class="block max-w-full truncate rounded text-left text-sm font-bold text-slate-900 hover:text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                    >
                                        {{ $customer->name }}
                                    </button>
                                    <p class="mt-0.5 font-mono text-xs tabular-nums text-slate-500">{{ $customer->phone ?: 'Tanpa nomor' }}</p>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                @if ($customer->transactions_count >= 10)
                                    <span class="inline-flex items-center gap-0.5 rounded-md border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-xs font-bold text-amber-800" title="Pelanggan loyal">
                                        <x-lucide-crown class="size-3 text-amber-600" aria-hidden="true" />
                                        <span class="sr-only sm:not-sr-only">Loyal</span>
                                    </span>
                                @endif
                                <span class="inline-flex items-center whitespace-nowrap rounded-md border border-slate-200/80 bg-slate-100 px-2 py-0.5 font-mono text-xs font-bold tabular-nums text-slate-700">
                                    {{ $customer->transactions_count }} Nota
                                </span>
                            </div>
                        </div>

                        <p class="flex items-center gap-1.5 text-xs text-slate-600 sm:text-sm">
                            <x-lucide-map-pin class="size-3.5 shrink-0 text-slate-500" aria-hidden="true" />
                            <span class="truncate">{{ $customer->address ?: 'Alamat belum dicatat' }}</span>
                        </p>

                        <div class="flex items-center justify-between gap-2 border-t border-slate-100 pt-3" @click.stop>
                            <span class="min-w-0 flex-1 truncate text-xs font-medium text-slate-500">Terdaftar {{ $cData['registered_at'] ?? '-' }}</span>
                            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                                <button
                                    type="button"
                                    @click="openEdit({{ $customer->id }})"
                                    class="inline-flex min-h-10 pointer-coarse:min-h-11 items-center gap-1 whitespace-nowrap rounded-xl border border-amber-200 bg-amber-50/80 px-2.5 py-1.5 text-xs font-bold text-amber-900 transition hover:border-amber-700 hover:bg-amber-700 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:px-3 cursor-pointer"
                                >
                                    <x-lucide-pencil class="size-3.5 shrink-0" aria-hidden="true" />
                                    <span>Edit</span>
                                </button>
                                <button
                                    type="button"
                                    @click="openDetail({{ $customer->id }})"
                                    class="inline-flex min-h-10 pointer-coarse:min-h-11 items-center gap-1 whitespace-nowrap rounded-xl bg-brand-700 px-3 py-1.5 text-xs font-bold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                >
                                    <x-lucide-eye class="size-3.5 shrink-0 text-brand-200" aria-hidden="true" />
                                    <span>Detail</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-500">
                        <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                            <x-lucide-users class="size-6" aria-hidden="true" />
                        </div>
                        <p class="mt-3 text-sm font-bold text-slate-800">Tidak ada pelanggan ditemukan</p>
                        <p class="mt-1 text-xs text-slate-500">
                            @if ($search !== '')
                                Tidak ada hasil untuk kata kunci "{{ $search }}".
                            @else
                                Belum ada pelanggan terdaftar dalam filter ini.
                            @endif
                        </p>
                        <button
                            type="button"
                            @click="openCreate()"
                            class="mt-4 inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-brand-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                        >
                            <x-lucide-user-plus class="size-4" aria-hidden="true" />
                            <span>Daftarkan Pelanggan Baru</span>
                        </button>
                    </div>
                @endforelse
            </div>

            {{-- Pagination Footer --}}
            @if ($customers->hasPages())
                <div class="border-t border-slate-100 bg-slate-50/50 px-4 py-3.5 sm:px-5">
                    {{ $customers->links() }}
                </div>
            @endif
        </div>

        {{-- ========================================================================= --}}
        {{-- UNIFIED SLIDE-OVER SHEET DRAWER                                           --}}
        {{-- Mode: 'detail' (Profil & Riwayat) | 'edit' (Inline Edit) | 'create' (Baru)--}}
        {{-- ========================================================================= --}}
        <x-ui.sheet
            show="drawerOpen"
            name="customer-panel"
            maxWidth="xl"
            @close="closeDrawer()"
        >
            {{-- Custom Docked Header --}}
            <x-slot:header>
                <div class="flex w-full min-w-0 items-center justify-between gap-2.5 pr-1">
                    {{-- Judul Mode Detail --}}
                    <div x-show="drawerMode === 'detail'" class="flex min-w-0 items-center gap-3">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-xl border border-brand-200/60 bg-brand-50 font-mono text-sm font-bold text-brand-700"
                            x-text="selectedCustomer?.initials || 'CU'"
                        ></div>
                        <div class="min-w-0">
                            <h2 id="customer-panel-title" class="truncate text-sm font-bold text-slate-900 sm:text-base" x-text="selectedCustomer?.name || 'Profil Pelanggan'"></h2>
                            <p class="font-mono text-xs tabular-nums text-slate-500" x-text="selectedCustomer?.phone || '-'"></p>
                        </div>
                    </div>

                    {{-- Judul Mode Edit --}}
                    <div x-show="drawerMode === 'edit'" class="flex min-w-0 items-center gap-2.5">
                        <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-700">
                            <x-lucide-pencil class="size-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-slate-900">Edit Data Pelanggan</h2>
                            <p class="text-xs text-slate-500">Perbarui kontak dan alamat domisili</p>
                        </div>
                    </div>

                    {{-- Judul Mode Tambah Baru --}}
                    <div x-show="drawerMode === 'create'" class="flex min-w-0 items-center gap-2.5">
                        <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <x-lucide-user-plus class="size-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-slate-900">Tambah Pelanggan Baru</h2>
                            <p class="text-xs text-slate-500">Daftarkan pelanggan ke direktori kasir</p>
                        </div>
                    </div>

                    {{-- Badge Status Order Terkini (Hanya tampil di Mode Detail) --}}
                    <div x-show="drawerMode === 'detail'" class="shrink-0">
                        <template x-if="selectedCustomer?.active_status === 'Diproses' || selectedCustomer?.active_status === 'Diterima'">
                            <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-xs font-bold text-amber-800">
                                <span class="size-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                                <span>Diproses</span>
                            </span>
                        </template>
                        <template x-if="selectedCustomer?.active_status === 'Selesai'">
                            <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full border border-sky-200 bg-sky-50 px-2 py-0.5 text-xs font-bold text-sky-800">
                                <span class="size-1.5 rounded-full bg-sky-500" aria-hidden="true"></span>
                                <span>Siap Ambil</span>
                            </span>
                        </template>
                        <template x-if="!selectedCustomer?.active_status">
                            <span class="inline-flex items-center whitespace-nowrap rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-500">
                                Tanpa Aktif
                            </span>
                        </template>
                    </div>
                </div>
            </x-slot:header>

            {{-- ============================================================= --}}
            {{-- ISI BODY 1: MODE DETAIL & RIWAYAT NOTA                        --}}
            {{-- ============================================================= --}}
            <div x-show="drawerMode === 'detail'" class="space-y-5">
                {{-- Hero Quick Actions Bar --}}
                <div class="flex flex-col items-stretch gap-2 sm:flex-row sm:items-center">
                    <a
                        :href="selectedCustomer?.create_order_url"
                        class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                        title="Buka Kasir POS untuk membuat nota cucian baru bagi pelanggan ini"
                    >
                        <x-lucide-plus-circle class="size-4 text-brand-200" aria-hidden="true" />
                        <span>Buka Kasir POS</span>
                    </a>

                    <template x-if="selectedCustomer?.whatsapp_url">
                        <a
                            :href="selectedCustomer?.whatsapp_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-sm font-bold text-emerald-800 transition hover:bg-emerald-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 cursor-pointer"
                            title="Buka obrolan WhatsApp"
                        >
                            <x-lucide-message-circle class="size-4 text-emerald-600" aria-hidden="true" />
                            <span>Chat WhatsApp</span>
                        </a>
                    </template>
                </div>

                {{-- Kartu Ringkasan Informasi Profil Pelanggan --}}
                <div class="space-y-3.5 rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-700">Informasi Kontak</span>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="openEdit(selectedCustomerId)"
                                class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 transition hover:border-amber-700 hover:bg-amber-50 hover:text-amber-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                            >
                                <x-lucide-pencil class="size-3.5 text-slate-500" aria-hidden="true" />
                                <span>Edit Profil</span>
                            </button>
                            <template x-if="!selectedCustomer?.has_transactions">
                                <button
                                    type="button"
                                    @click="openDelete(selectedCustomer)"
                                    class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg border border-rose-200 bg-rose-50/70 px-2.5 py-1 text-xs font-bold text-rose-700 transition hover:bg-rose-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 cursor-pointer"
                                    title="Hapus data pelanggan"
                                >
                                    <x-lucide-trash-2 class="size-3.5" aria-hidden="true" />
                                    <span>Hapus</span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nomor WhatsApp</span>
                            <p class="mt-0.5 font-mono text-sm font-bold tabular-nums text-slate-800" x-text="selectedCustomer?.phone || '-'"></p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Terdaftar Sejak</span>
                            <p class="mt-0.5 font-semibold text-slate-800" x-text="selectedCustomer?.registered_at || '-'"></p>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Alamat Domisili</span>
                            <p class="mt-0.5 font-medium text-slate-700" x-text="selectedCustomer?.address || 'Alamat domisili belum dicatat'"></p>
                        </div>
                    </div>

                    {{-- Metric Pengeluaran & Total Nota --}}
                    <div class="grid grid-cols-2 gap-2.5 border-t border-slate-100 pt-3">
                        <div class="rounded-xl bg-slate-50 p-2.5">
                            <span class="text-xs font-medium text-slate-500">Total Pesanan</span>
                            <p class="mt-0.5 font-mono text-sm font-bold tabular-nums text-slate-900">
                                <span x-text="selectedCustomer?.total_transactions || 0"></span> Nota
                            </p>
                        </div>
                        <div class="rounded-xl bg-slate-50 p-2.5">
                            <span class="text-xs font-medium text-slate-500">Total Belanja</span>
                            <p class="mt-0.5 font-mono text-sm font-bold tabular-nums text-brand-700" x-text="selectedCustomer?.total_spent_formatted || 'Rp 0'"></p>
                        </div>
                    </div>
                </div>

                {{-- Daftar Riwayat Transaksi Nota Cucian --}}
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            <x-lucide-receipt class="size-4 text-brand-600" aria-hidden="true" />
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Riwayat Nota Cucian Terakhir</h3>
                        </div>
                        <span class="text-xs font-medium text-slate-500" x-text="(selectedCustomer?.transactions?.length || 0) + ' Transaksi'"></span>
                    </div>

                    {{-- List Item Transaksi --}}
                    <div class="space-y-2">
                        <template x-for="trx in selectedCustomer?.transactions" :key="trx.id">
                            <div class="rounded-xl border border-slate-200 bg-white p-3 transition hover:border-slate-300">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                                        <span class="font-mono text-sm font-bold text-slate-900" x-text="trx.code"></span>
                                        <span
                                            class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-bold ring-1 ring-inset"
                                            :class="{
                                                'bg-sky-50 text-sky-800 ring-sky-300': trx.status === 'Selesai',
                                                'bg-amber-50 text-amber-800 ring-amber-300': trx.status === 'Diproses',
                                                'bg-slate-50 text-slate-700 ring-slate-300': trx.status === 'Diterima',
                                                'bg-emerald-50 text-emerald-800 ring-emerald-300': trx.status === 'Diambil',
                                                'bg-rose-50 text-rose-800 ring-rose-300': trx.status === 'Dibatalkan'
                                            }"
                                            x-text="trx.status"
                                        ></span>
                                    </div>
                                    <span class="shrink-0 font-mono text-sm font-bold tabular-nums text-slate-900" x-text="trx.total_formatted"></span>
                                </div>

                                <div class="mt-1 flex items-center justify-between gap-2 text-xs text-slate-500">
                                    <span class="min-w-0 truncate" x-text="trx.services_summary"></span>
                                    <span class="shrink-0 tabular-nums" x-text="trx.date"></span>
                                </div>

                                <div class="mt-2.5 flex items-center justify-between border-t border-slate-100 pt-2">
                                    <span
                                        class="inline-flex items-center rounded-md px-1.5 py-0.5 text-xs font-bold"
                                        :class="{
                                            'bg-emerald-50 text-emerald-700': trx.payment_status === 'Lunas',
                                            'bg-amber-50 text-amber-800': trx.payment_status === 'DP' || trx.payment_status === 'Perlu Refund',
                                            'bg-slate-100 text-slate-600': trx.payment_status === 'Dibatalkan',
                                            'bg-rose-50 text-rose-700': trx.payment_status === 'Belum Bayar'
                                        }"
                                        x-text="trx.payment_status"
                                    ></span>

                                    <a
                                        :href="trx.show_url"
                                        class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg px-2 text-xs font-bold text-brand-700 transition hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    >
                                        <span>Buka Detail Nota</span>
                                        <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                                    </a>
                                </div>
                            </div>
                        </template>

                        {{-- Empty State Transaksi --}}
                        <template x-if="!selectedCustomer?.transactions || selectedCustomer?.transactions?.length === 0">
                            <div class="space-y-2 rounded-2xl border border-dashed border-slate-200 bg-slate-50/60 p-6 text-center text-slate-500">
                                <div class="mx-auto flex size-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500">
                                    <x-lucide-inbox class="size-5" aria-hidden="true" />
                                </div>
                                <p class="text-sm font-bold text-slate-800">Belum Ada Riwayat Cucian</p>
                                <p class="mx-auto max-w-xs text-xs text-slate-500">
                                    Pelanggan ini belum pernah melakukan pemesanan. Klik tombol "Buka Kasir POS" di atas untuk membuat nota pertama.
                                </p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- ============================================================= --}}
            {{-- ISI BODY 2: MODE EDIT DATA PELANGGAN (INLINE DI DRAWER)       --}}
            {{-- ============================================================= --}}
            <div x-show="drawerMode === 'edit'" class="space-y-4">
                <form
                    id="form-edit-customer"
                    method="POST"
                    :action="selectedCustomer?.update_url"
                    target="_self"
                    class="space-y-4"
                    @submit="isSubmitting = true"
                >
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="edit_customer_name" class="block text-sm font-bold text-slate-700">
                            Nama Pelanggan <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <div class="relative mt-1.5">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                                <x-lucide-user class="size-4" aria-hidden="true" />
                            </div>
                            <input
                                type="text"
                                id="edit_customer_name"
                                name="name"
                                required
                                maxlength="100"
                                autocomplete="name"
                                x-model="editForm.name"
                                placeholder="Masukkan nama lengkap pelanggan"
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-base font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            />
                        </div>
                    </div>

                    <div>
                        <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                            <label for="edit_customer_phone" class="text-sm font-bold text-slate-700">Nomor Telepon / WhatsApp&nbsp;<span class="text-rose-600" aria-hidden="true">*</span></label>
                            <span class="whitespace-nowrap text-xs text-slate-500">Format: 08xxx</span>
                        </div>
                        <div class="relative mt-1.5">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                                <x-lucide-phone class="size-4" aria-hidden="true" />
                            </div>
                            <input
                                type="tel"
                                id="edit_customer_phone"
                                name="phone"
                                inputmode="tel"
                                autocomplete="tel"
                                required
                                maxlength="20"
                                x-model="editForm.phone"
                                @input="editForm.phone = formatPhone($event.target.value)"
                                placeholder="081234567890"
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 font-mono text-base font-bold tabular-nums text-slate-900 placeholder:font-sans placeholder:font-normal placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            />
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Nomor ini otomatis digunakan untuk link WhatsApp struk dan notifikasi cucian.</p>
                    </div>

                    <div>
                        <label for="edit_customer_address" class="block text-sm font-bold text-slate-700">
                            Alamat Domisili <span class="font-normal text-slate-500">(Opsional)</span>
                        </label>
                        <div class="relative mt-1.5">
                            <textarea
                                id="edit_customer_address"
                                name="address"
                                rows="3"
                                maxlength="500"
                                autocomplete="street-address"
                                x-model="editForm.address"
                                placeholder="Contoh: Jl. Merpati No. 12, Nganjuk"
                                class="w-full resize-none rounded-xl border border-slate-300 bg-white p-3 text-base text-slate-900 placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            ></textarea>
                        </div>
                    </div>
                </form>
            </div>

            {{-- ============================================================= --}}
            {{-- ISI BODY 3: MODE TAMBAH PELANGGAN BARU (DI DALAM DRAWER)      --}}
            {{-- ============================================================= --}}
            <div x-show="drawerMode === 'create'" class="space-y-4">
                <form
                    id="form-create-customer"
                    method="POST"
                    action="{{ route("{$currentRoutePrefix}.customers.store") }}"
                    target="_self"
                    class="space-y-4"
                    @submit="isSubmitting = true"
                >
                    @csrf

                    <div>
                        <label for="create_customer_name" class="block text-sm font-bold text-slate-700">
                            Nama Pelanggan <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <div class="relative mt-1.5">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                                <x-lucide-user class="size-4" aria-hidden="true" />
                            </div>
                            <input
                                type="text"
                                id="create_customer_name"
                                name="name"
                                required
                                maxlength="100"
                                autocomplete="name"
                                x-model="createForm.name"
                                placeholder="Masukkan nama lengkap pelanggan"
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-base font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            />
                        </div>
                    </div>

                    <div>
                        <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                            <label for="create_customer_phone" class="text-sm font-bold text-slate-700">Nomor Telepon / WhatsApp&nbsp;<span class="text-rose-600" aria-hidden="true">*</span></label>
                            <span class="whitespace-nowrap text-xs text-slate-500">Format: 08xxx</span>
                        </div>
                        <div class="relative mt-1.5">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                                <x-lucide-phone class="size-4" aria-hidden="true" />
                            </div>
                            <input
                                type="tel"
                                id="create_customer_phone"
                                name="phone"
                                inputmode="tel"
                                autocomplete="tel"
                                required
                                maxlength="20"
                                x-model="createForm.phone"
                                @input="createForm.phone = formatPhone($event.target.value)"
                                placeholder="081234567890"
                                class="min-h-11 w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 font-mono text-base font-bold tabular-nums text-slate-900 placeholder:font-sans placeholder:font-normal placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            />
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Format otomatis 08xxx untuk pembuatan link WhatsApp nota.</p>
                    </div>

                    <div>
                        <label for="create_customer_address" class="block text-sm font-bold text-slate-700">
                            Alamat Domisili <span class="font-normal text-slate-500">(Opsional)</span>
                        </label>
                        <div class="relative mt-1.5">
                            <textarea
                                id="create_customer_address"
                                name="address"
                                rows="3"
                                maxlength="500"
                                autocomplete="street-address"
                                x-model="createForm.address"
                                placeholder="Contoh: Jl. Merpati No. 12, Nganjuk"
                                class="w-full resize-none rounded-xl border border-slate-300 bg-white p-3 text-base text-slate-900 placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            ></textarea>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Custom Docked Sticky Footer --}}
            <x-slot:footer>
                {{-- Footer Mode Detail --}}
                <div x-show="drawerMode === 'detail'" class="flex w-full items-center justify-between gap-2">
                    <span class="hidden font-mono text-xs text-slate-500 lg:inline">Tekan Esc untuk tutup</span>
                    <button
                        type="button"
                        @click="closeDrawer()"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:ml-auto sm:w-auto cursor-pointer"
                    >
                        Tutup Panel
                    </button>
                </div>

                {{-- Footer Mode Edit --}}
                <div x-show="drawerMode === 'edit'" class="flex w-full flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
                    <button
                        type="button"
                        @click="drawerMode = 'detail'"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:w-auto cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="const f = document.getElementById('form-edit-customer'); if (f?.reportValidity()) { isSubmitting = true; f.submit(); }"
                        :disabled="isSubmitting"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-brand-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:pointer-events-none disabled:opacity-50 sm:w-auto cursor-pointer"
                    >
                        <x-lucide-check class="size-4 shrink-0" aria-hidden="true" />
                        <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
                        <kbd class="ml-0.5 hidden rounded-md border border-brand-600/50 bg-brand-800/90 px-1.5 py-0.5 font-mono text-xs font-medium text-brand-100 lg:inline-block">Ctrl+Enter</kbd>
                    </button>
                </div>

                {{-- Footer Mode Tambah Baru --}}
                <div x-show="drawerMode === 'create'" class="flex w-full flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
                    <button
                        type="button"
                        @click="closeDrawer()"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:w-auto cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="const f = document.getElementById('form-create-customer'); if (f?.reportValidity()) { isSubmitting = true; f.submit(); }"
                        :disabled="isSubmitting"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-brand-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:pointer-events-none disabled:opacity-50 sm:w-auto cursor-pointer"
                    >
                        <x-lucide-check class="size-4 shrink-0" aria-hidden="true" />
                        <span x-text="isSubmitting ? 'Mendaftarkan...' : 'Daftarkan Pelanggan'">Daftarkan Pelanggan</span>
                        <kbd class="ml-0.5 hidden rounded-md border border-brand-600/50 bg-brand-800/90 px-1.5 py-0.5 font-mono text-xs font-medium text-brand-100 lg:inline-block">Ctrl+Enter</kbd>
                    </button>
                </div>
            </x-slot:footer>
        </x-ui.sheet>

        {{-- Dialog Modal Konfirmasi Hapus Pelanggan --}}
        <x-ui.modal
            show="deleteModalOpen"
            title="Konfirmasi Hapus Pelanggan"
            description="Tindakan ini permanen dan akan menghapus kontak pelanggan dari sistem."
            maxWidth="sm"
        >
            <div class="space-y-3">
                <p class="text-sm text-slate-600">
                    Apakah Anda yakin ingin menghapus pelanggan <span class="font-bold text-slate-900" x-text="deleteForm.name"></span>?
                </p>
                <div class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-2.5 text-xs text-amber-800">
                    <x-lucide-alert-triangle class="mt-0.5 size-4 shrink-0 text-amber-600" aria-hidden="true" />
                    <span>Penghapusan hanya diperbolehkan untuk pelanggan yang belum memiliki riwayat transaksi cucian apapun.</span>
                </div>

                <form method="POST" :action="deleteForm.actionUrl" class="mt-4 flex flex-col-reverse gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:items-center sm:justify-end">
                    @csrf
                    @method('DELETE')
                    <button
                        type="button"
                        @click="deleteModalOpen = false"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:w-auto cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-3.5 py-2 text-sm font-bold text-white transition hover:bg-rose-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 sm:w-auto cursor-pointer"
                    >
                        <x-lucide-trash-2 class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>Ya, Hapus Pelanggan</span>
                    </button>
                </form>
            </div>
        </x-ui.modal>
    </div>

    <script>
        (function() {
            function registerCustomerManager() {
                if (typeof Alpine === 'undefined') return;

                Alpine.data('customerManager', (customersMap = {}, autoOpenId = null) => ({
                    drawerOpen: false,
                    drawerMode: 'detail',
                    selectedCustomerId: null,
                    customersMap: customersMap,
                    editForm: { id: '', name: '', phone: '', address: '' },
                    createForm: { name: '', phone: '', address: '' },
                    deleteModalOpen: false,
                    deleteForm: { id: '', name: '', actionUrl: '' },
                    isSubmitting: false,

                    get selectedCustomer() {
                        return this.selectedCustomerId ? (this.customersMap[this.selectedCustomerId] || null) : null;
                    },

                    formatPhone(val) {
                        if (!val) return '';
                        let cleaned = val.toString().trim().replace(/[^\d+]/g, '');
                        if (cleaned.startsWith('+62')) {
                            let rest = cleaned.substring(3).replace(/^0+/, '');
                            return '0' + rest;
                        } else if (cleaned.startsWith('62')) {
                            let rest = cleaned.substring(2).replace(/^0+/, '');
                            return '0' + rest;
                        } else if (cleaned.startsWith('8')) {
                            return '0' + cleaned;
                        }
                        return cleaned.replace(/^\+/, '');
                    },

                    openDetail(id) {
                        if (!this.customersMap[id]) return;
                        this.selectedCustomerId = id;
                        this.drawerMode = 'detail';
                        this.drawerOpen = true;
                    },

                    openEdit(id) {
                        const c = this.customersMap[id];
                        if (!c) return;
                        this.selectedCustomerId = id;
                        this.editForm = {
                            id: c.id,
                            name: c.name,
                            phone: c.phone,
                            address: c.address === '-' ? '' : c.address
                        };
                        this.drawerMode = 'edit';
                        this.drawerOpen = true;
                    },

                    openCreate() {
                        this.createForm = { name: '', phone: '', address: '' };
                        this.drawerMode = 'create';
                        this.drawerOpen = true;
                        setTimeout(() => {
                            const el = document.getElementById('create_customer_name');
                            if (el) el.focus();
                        }, 150);
                    },

                    openDelete(customer) {
                        this.deleteForm = {
                            id: customer.id,
                            name: customer.name,
                            actionUrl: customer.delete_url
                        };
                        this.deleteModalOpen = true;
                    },

                    closeDrawer() {
                        if (this.isSubmitting) return;
                        this.drawerOpen = false;
                        setTimeout(() => {
                            this.drawerMode = 'detail';
                        }, 250);
                    },

                    init() {
                        if (autoOpenId && this.customersMap[autoOpenId]) {
                            this.openDetail(autoOpenId);
                        }

                        window.addEventListener('keydown', (e) => {
                            if (e.isComposing || e.keyCode === 229) {
                                return;
                            }

                            if (e.key === 'Escape' && this.drawerOpen) {
                                this.closeDrawer();
                                return;
                            }

                            if ((e.ctrlKey || e.metaKey) && !e.altKey && e.key === 'Enter' && this.drawerOpen) {
                                e.preventDefault();
                                e.stopPropagation();

                                if (this.drawerMode === 'edit') {
                                    const form = document.getElementById('form-edit-customer');
                                    if (form && form.reportValidity()) {
                                        this.isSubmitting = true;
                                        form.submit();
                                    }
                                } else if (this.drawerMode === 'create') {
                                    const form = document.getElementById('form-create-customer');
                                    if (form && form.reportValidity()) {
                                        this.isSubmitting = true;
                                        form.submit();
                                    }
                                }
                            }
                        });
                    }
                }));
            }

            if (typeof Alpine === 'undefined') {
                document.addEventListener('alpine:init', registerCustomerManager);
            } else {
                registerCustomerManager();
            }
        })();
    </script>
</x-layouts::app>
