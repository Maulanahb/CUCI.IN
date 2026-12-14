@php
    $currentRoutePrefix = $routePrefix ?? (request()->routeIs('admin.*') ? 'admin' : 'staff');
    $transactionIndexRoute = Route::has("{$currentRoutePrefix}.transactions.index")
        ? route("{$currentRoutePrefix}.transactions.index")
        : (Route::has('staff.transactions.index') ? route('staff.transactions.index') : route('dashboard'));
    $customerDirectory = $customers->mapWithKeys(fn ($c) => [
        (string) $c->id => [
            'id' => (string) $c->id,
            'name' => $c->name,
            'phone' => \App\Support\IndonesianMobileNumber::normalize($c->phone),
            'address' => $c->address ?? '',
        ],
    ]);
    $oldCustomerId = old('customer_id', $selectedCustomerId);
@endphp

<x-layouts::app title="Transaksi Baru (POS)">
    <div
        class="space-y-6 pb-36 lg:pb-0"
        x-data="posTransactionManager()"
    >
        {{-- Top Bar Navigasi Kasir --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Kasir POS — Transaksi Baru</h1>
                <p class="mt-2 text-sm text-slate-600">
                    Pilih layanan, sesuaikan berat cucian, lalu simpan transaksi.
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <x-ui.button
                    variant="soft"
                    size="md"
                    href="{{ $transactionIndexRoute }}"
                >
                    <x-lucide-arrow-left class="size-4 text-brand-700" aria-hidden="true" />
                    <span>Daftar Transaksi</span>
                </x-ui.button>
            </div>
        </div>

        {{-- Bar Pintasan Keyboard POS (Desktop / Laptop) --}}
        <div class="hidden lg:flex flex-wrap items-center gap-x-4 gap-y-2 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-600">
            <span class="flex items-center gap-1.5 font-bold text-slate-800">
                <x-lucide-keyboard class="size-4 text-brand-700" aria-hidden="true" />
                <span>Pintasan POS:</span>
            </span>
            @if ($services->count() >= 15)
                <div class="flex items-center gap-1.5">
                    <kbd class="rounded-md border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-bold text-slate-800">/</kbd>
                    <span class="font-mono text-xs text-slate-500">(F1)</span>
                    <span class="text-slate-700">Cari Layanan</span>
                </div>
                <span class="text-slate-500" aria-hidden="true">&middot;</span>
            @endif
            <div class="flex items-center gap-1.5">
                <kbd class="rounded-md border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-bold text-slate-800">Alt+P</kbd>
                <span class="text-slate-700">Pelanggan Baru</span>
            </div>
            <span class="text-slate-500" aria-hidden="true">&middot;</span>
            <div class="flex items-center gap-1.5">
                <kbd class="rounded-md border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-bold text-slate-800">Ctrl+Enter</kbd>
                <span class="font-mono text-xs text-slate-500">(F9)</span>
                <span class="text-slate-700">Simpan Nota</span>
            </div>
        </div>

        {{-- Alert Error Global --}}
        @if ($errors->any())
            <x-ui.alert variant="destructive" title="Terdapat kesalahan pada input transaksi:" dismissible>
                <ul class="list-inside list-disc space-y-0.5 pl-1 text-sm font-normal">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- SPLIT-SCREEN LAYOUT POS (Kiri: Katalog Cepat | Kanan: Tiket Nota) --}}
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">

            {{-- ======================================================== --}}
            {{-- KOLOM KIRI (7/12): KATALOG CEPAT LAYANAN LAUNDRY         --}}
            {{-- ======================================================== --}}
            <div class="min-w-0 space-y-4 lg:col-span-7">
                @if ($services->count() >= 15)
                    {{-- Search Bar & Filter Layanan (hanya tampil jika katalog >= 15 layanan) --}}
                    <search class="block rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
                        <h2 class="mb-3.5 text-base font-bold tracking-tight text-slate-900 sm:text-lg">Katalog Layanan</h2>
                        <div class="flex flex-col gap-3">
                            <div class="relative flex-1">
                                <label for="service-search-input" class="sr-only">Cari layanan laundry</label>
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                                    <x-lucide-search class="size-4" aria-hidden="true" />
                                </div>
                                <input
                                    type="search"
                                    id="service-search-input"
                                    x-model="searchQuery"
                                    spellcheck="false"
                                    autocomplete="off"
                                    enterkeyhint="search"
                                    placeholder="Cari nama layanan..."
                                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50/50 py-2.5 pl-10 pr-11 text-base text-slate-900 placeholder:text-slate-500 transition focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                />
                                <button
                                    type="button"
                                    x-show="searchQuery"
                                    x-cloak
                                    @click="searchQuery = ''; document.getElementById('service-search-input')?.focus()"
                                    aria-label="Hapus pencarian layanan"
                                    class="absolute inset-y-0 right-0 inline-flex size-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 cursor-pointer"
                                >
                                    <x-lucide-x class="size-4" aria-hidden="true" />
                                </button>
                            </div>

                            {{-- Category Filter Pills --}}
                            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Kategori layanan">
                                <button
                                    type="button"
                                    @click="selectedCategory = 'all'; searchQuery = ''"
                                    :aria-pressed="(selectedCategory === 'all' && searchQuery === '').toString()"
                                    :class="selectedCategory === 'all' && searchQuery === '' ? 'bg-brand-700 text-white font-bold' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center rounded-lg px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm cursor-pointer"
                                >
                                    Semua
                                </button>
                                <button
                                    type="button"
                                    @click="selectedCategory = 'express'; searchQuery = ''"
                                    :aria-pressed="(selectedCategory === 'express').toString()"
                                    :class="selectedCategory === 'express' ? 'bg-amber-600 text-white font-bold border-amber-600' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100'"
                                    class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center gap-1 rounded-lg border px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm cursor-pointer"
                                >
                                    <x-lucide-zap class="size-3.5 text-amber-600" x-bind:class="selectedCategory === 'express' ? 'text-white' : 'text-amber-600'" aria-hidden="true" />
                                    <span>Paket Kilat</span>
                                </button>
                                <button
                                    type="button"
                                    @click="selectedCategory = 'kiloan'; searchQuery = ''"
                                    :aria-pressed="(selectedCategory === 'kiloan').toString()"
                                    :class="selectedCategory === 'kiloan' ? 'bg-brand-700 text-white font-bold' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center rounded-lg px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm cursor-pointer"
                                >
                                    Kiloan (Kg)
                                </button>
                                <button
                                    type="button"
                                    @click="selectedCategory = 'satuan'; searchQuery = ''"
                                    :aria-pressed="(selectedCategory === 'satuan').toString()"
                                    :class="selectedCategory === 'satuan' ? 'bg-brand-700 text-white font-bold' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center rounded-lg px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm cursor-pointer"
                                >
                                    Satuan (Pcs)
                                </button>
                                <button
                                    type="button"
                                    @click="selectedCategory = 'khusus'; searchQuery = ''"
                                    :aria-pressed="(selectedCategory === 'khusus').toString()"
                                    :class="selectedCategory === 'khusus' ? 'bg-brand-700 text-white font-bold' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                    class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center rounded-lg px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm cursor-pointer"
                                >
                                    Khusus
                                </button>
                            </div>
                        </div>
                    </search>
                @else
                    <div class="flex items-center justify-between px-0.5">
                        <h2 class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">Katalog Layanan</h2>
                    </div>
                @endif

                {{-- Grid Cards Katalog Layanan --}}
                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-2">
                    <template x-for="service in filteredServices" :key="service.id">
                        <button
                            type="button"
                            :aria-label="'Tambah ' + service.name + ' ke nota'"
                            @click="selectServiceCard(service)"
                            class="group relative flex min-w-0 flex-col justify-between rounded-2xl border p-4 text-left select-none transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 cursor-pointer"
                            :class="getItemInCart(service.id) ? 'border-brand-600 bg-brand-50/40 ring-1 ring-brand-200' : 'border-slate-200 bg-white hover:border-brand-300 hover:bg-brand-50/20'"
                        >
                            <span class="block w-full">
                                <span class="flex items-start justify-between gap-2">
                                    <span
                                        class="flex size-9 items-center justify-center rounded-xl transition-colors"
                                        :class="service.is_express ? 'bg-amber-100 text-amber-700' : (getItemInCart(service.id) ? 'bg-brand-700 text-white' : 'bg-brand-50 text-brand-700 group-hover:bg-brand-100')"
                                    >
                                        <template x-if="service.is_express">
                                            <x-lucide-zap class="size-5 text-amber-700" aria-hidden="true" />
                                        </template>
                                        <template x-if="!service.is_express">
                                            <x-lucide-shirt class="size-5" aria-hidden="true" />
                                        </template>
                                    </span>

                                    <span class="flex flex-wrap items-center justify-end gap-1">
                                        <template x-if="service.is_express">
                                            <span class="inline-flex items-center gap-0.5 rounded-md border border-amber-300 bg-amber-100 px-1.5 py-0.5 text-xs font-bold text-amber-800">
                                                <x-lucide-zap class="size-3" aria-hidden="true" /> KILAT
                                            </span>
                                        </template>
                                        <x-ui.badge tone="neutral" size="sm" class="gap-1 font-mono tabular-nums text-slate-600">
                                            <x-lucide-clock class="size-3 text-slate-500" aria-hidden="true" />
                                            <span x-text="service.estimated_duration + ' Jam'"></span>
                                        </x-ui.badge>
                                        <template x-if="getMinimumOrder(service) > 1">
                                            <span
                                                class="inline-flex items-center rounded-md border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-xs font-semibold tabular-nums text-slate-700"
                                                x-text="'Min. ' + formatWeight(getMinimumOrder(service)) + ' ' + (service.unit === 'pcs' ? 'Pcs' : (service.unit === 'meter' ? 'M²' : 'Kg'))"
                                            ></span>
                                        </template>
                                    </span>
                                </span>

                                <span class="mt-3 block text-base font-bold text-slate-900 transition-colors group-hover:text-brand-700" x-text="service.name"></span>
                                <span class="block text-xs text-slate-500 sm:text-sm" x-text="'Tarif per ' + (service.unit === 'pcs' ? 'satuan (pcs)' : (service.unit === 'meter' ? 'meter (m²)' : 'kilogram (kg)'))"></span>
                            </span>

                            <span class="mt-4 flex w-full flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
                                <span class="block">
                                    <span class="font-mono text-lg font-bold tabular-nums text-brand-800" x-text="formatRupiah(service.price)"></span>
                                    <span class="text-xs font-semibold text-slate-500" x-text="' / ' + (service.unit === 'pcs' ? 'pcs' : (service.unit === 'meter' ? 'm²' : 'kg'))"></span>
                                </span>

                                <span class="flex items-center gap-1.5">
                                    <template x-if="getItemInCart(service.id)">
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-100/90 px-2 py-1 font-mono text-xs font-bold tabular-nums text-emerald-800">
                                            <x-lucide-check class="size-3 text-emerald-700" aria-hidden="true" />
                                            <span x-text="formatInputQuantity(getCartQuantityForService(service.id), service.id) + ' ' + (service.unit || 'kg')"></span>
                                        </span>
                                    </template>
                                    <span
                                        class="inline-flex size-8 items-center justify-center rounded-lg transition-colors"
                                        :class="getItemInCart(service.id) ? 'bg-brand-700 text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-brand-700 group-hover:text-white'"
                                    >
                                        <x-lucide-plus class="size-4" aria-hidden="true" />
                                    </span>
                                </span>
                            </span>
                        </button>
                    </template>
                </div>

                {{-- Fallback: Empty search/filter result --}}
                <div x-show="filteredServices.length === 0" x-cloak class="rounded-2xl border border-slate-200 bg-white p-8 text-center">
                    <x-lucide-search-x class="mx-auto size-10 text-slate-500" aria-hidden="true" />
                    <p class="mt-2 text-sm font-semibold text-slate-700">
                        <template x-if="searchQuery.trim() !== ''">
                            <span>Tidak ada layanan yang cocok dengan kata kunci "<span class="font-bold text-slate-900" x-text="searchQuery"></span>".</span>
                        </template>
                        <template x-if="searchQuery.trim() === ''">
                            <span>Belum ada layanan aktif pada kategori yang dipilih.</span>
                        </template>
                    </p>
                    <button
                        type="button"
                        @click="searchQuery = ''; selectedCategory = 'all'"
                        class="mt-3 inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-semibold text-brand-700 transition hover:bg-slate-100 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                    >
                        <x-lucide-rotate-ccw class="size-4" aria-hidden="true" />
                        <span>Tampilkan semua layanan</span>
                    </button>
                </div>

                {{-- Hidden Static Services for Crawler & Test Assertions --}}
                <div class="hidden" aria-hidden="true">
                    @foreach ($services as $service)
                        <div>
                            <span>{{ $service->name }}</span>
                            <span>{{ number_format($service->price, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- ======================================================== --}}
            {{-- KOLOM KANAN (5/12): NOTA KASIR TRANSAKSI POS (STICKY)    --}}
            {{-- ======================================================== --}}
            <div id="kasir-ticket-panel" class="min-w-0 scroll-mt-24 lg:sticky lg:top-4 lg:col-span-5">
                <form
                    novalidate
                    id="transaction-form"
                    method="POST"
                    enctype="multipart/form-data"
                    target="_self"
                    action="{{ route("{$currentRoutePrefix}.transactions.store") }}"
                    class="overflow-hidden rounded-2xl border border-slate-200 bg-white"
                    @submit="handleQuantitySubmit($event)"
                >
                    @csrf
                    <input type="hidden" name="idempotency_key" :value="idempotencyKey">

                    {{-- Header Nota Kasir --}}
                    <div class="border-b border-slate-200/80 bg-slate-50/70 p-4 sm:p-5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="flex size-8 items-center justify-center rounded-lg bg-brand-700 text-white">
                                    <x-lucide-receipt class="size-4" aria-hidden="true" />
                                </div>
                                <h2 class="text-base font-bold tracking-tight text-slate-900">Tiket Nota Kasir</h2>
                            </div>
                            <x-ui.badge tone="brand" size="sm" class="font-bold">
                                Draf Baru
                            </x-ui.badge>
                        </div>
                    </div>

                    <div class="space-y-5 p-4 sm:p-5">
                        {{-- Section 1: Data Pelanggan --}}
                        <div>
                            <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                                <label for="customer-search" class="text-sm font-bold text-slate-800">
                                    Data Pelanggan <span class="text-rose-600" aria-hidden="true">*</span>
                                </label>
                                <button
                                    type="button"
                                    id="btn-open-quick-customer"
                                    @click="openCustomerModal()"
                                    class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-1 rounded-lg px-2 text-xs font-bold text-brand-700 transition hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm cursor-pointer"
                                    data-tooltip="Pintasan keyboard: Alt+P"
                                >
                                    <x-lucide-user-plus class="size-3.5" aria-hidden="true" />
                                    <span>Pelanggan Baru</span>
                                </button>
                            </div>

                            <div class="relative">
                                <input type="hidden" id="customer_id" name="customer_id" value="{{ is_scalar($oldCustomerId) ? $oldCustomerId : '' }}">
                                <input
                                    id="customer-search"
                                    type="text"
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-expanded="false"
                                    aria-controls="customer-search-options"
                                    autocomplete="off"
                                    placeholder="Cari nama atau nomor HP"
                                    required
                                    @error('customer_id') aria-invalid="true" aria-describedby="customer_id-error" @enderror
                                    @class([
                                        'min-h-11 w-full rounded-xl border bg-white px-3 text-base text-slate-900 transition focus:outline-none focus:ring-2 sm:text-sm',
                                        'border-rose-300 focus:border-rose-500 focus:ring-rose-200' => $errors->has('customer_id'),
                                        'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('customer_id'),
                                    ])
                                >
                                <p data-validation-error-for="customer-search" role="alert" class="mt-1.5 text-xs font-medium text-rose-700" hidden></p>
                                <ul
                                    id="customer-search-options"
                                    role="listbox"
                                    aria-label="Hasil pencarian pelanggan"
                                    class="absolute z-20 mt-1 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white p-1 shadow-lg"
                                    hidden
                                ></ul>
                                <p id="customer-search-status" aria-live="polite" class="text-xs text-slate-600"></p>
                            </div>

                            @error('customer_id')
                                <p id="customer_id-error" role="alert" class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror

                            {{-- Preview Pelanggan Terpilih --}}
                            <div
                                id="customer-preview-card"
                                class="mt-2.5 hidden rounded-xl border border-emerald-200 bg-emerald-50/70 p-3"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex min-w-0 items-start gap-2.5">
                                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-sm font-bold text-emerald-800" id="preview-avatar">
                                            PL
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-slate-900" id="preview-name">-</p>
                                            <p class="font-mono text-xs tabular-nums text-slate-700 sm:text-sm" id="preview-phone">-</p>
                                            <p class="line-clamp-1 text-xs italic text-slate-600" id="preview-address">Alamat belum diisi</p>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        onclick="resetCustomerSelection()"
                                        aria-label="Ganti pelanggan terpilih"
                                        class="inline-flex size-9 pointer-coarse:size-11 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-emerald-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                    >
                                        <x-lucide-x class="size-4" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Section 2: Daftar Item Cucian Nota --}}
                        <div>
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-slate-800">Item Cucian</span>
                            </div>

                            <div class="space-y-2.5 lg:max-h-[380px] lg:overflow-y-auto lg:pr-1">
                                <div x-show="items.length === 0" class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-6 text-center text-xs text-slate-500 sm:text-sm">
                                    Klik kartu layanan di sebelah kiri untuk menambahkan item cucian.
                                </div>

                                <template x-for="(item, index) in items" :key="index">
                                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3 transition-colors hover:border-slate-300">
                                        <div class="mb-2 flex items-center justify-between gap-2">
                                            <x-ui.badge tone="brand" size="sm" class="font-bold" x-text="'Item #' + (index + 1)"></x-ui.badge>
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-mono text-sm font-bold tabular-nums text-brand-700" x-text="formatRupiah(getSubtotal(item))"></span>
                                                <button
                                                    type="button"
                                                    @click="removeItem(index)"
                                                    :aria-label="'Hapus baris item #' + (index + 1)"
                                                    class="inline-flex size-8 pointer-coarse:size-11 items-center justify-center rounded-lg text-slate-500 transition hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 cursor-pointer"
                                                >
                                                    <x-lucide-trash-2 class="size-3.5" aria-hidden="true" />
                                                </button>
                                            </div>
                                        </div>

                                        <div class="space-y-2">
                                            {{-- Layanan Terpilih --}}
                                            <div>
                                                <input
                                                    type="hidden"
                                                    :id="index === 0 ? 'service_id' : null"
                                                    :name="'items[' + index + '][service_id]'"
                                                    :value="item.service_id"
                                                />
                                                <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                                                    <span class="min-w-0 truncate text-sm font-bold text-slate-900" x-text="getService(item.service_id)?.name || 'Layanan'"></span>
                                                    <span class="shrink-0 font-mono text-xs font-medium tabular-nums text-slate-500" x-text="formatRupiah(getService(item.service_id)?.price || 0) + '/' + getItemUnitLabel(item.service_id)"></span>
                                                </div>
                                            </div>

                                            {{-- Stepper Input Berat/Kuantitas --}}
                                            <div class="flex flex-col gap-2">
                                                <div class="flex flex-1 items-center overflow-hidden rounded-lg border border-slate-300 bg-white focus-within:border-brand-600 focus-within:ring-2 focus-within:ring-brand-500/20">
                                                    <button
                                                        type="button"
                                                        @click="stepWeight(index, -1)"
                                                        :aria-label="getStepAriaLabel(item.service_id, 'Kurangi')"
                                                        :disabled="parseWeight(item.weight) <= 0"
                                                        class="inline-flex min-h-11 min-w-11 items-center justify-center text-sm font-bold text-slate-600 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 cursor-pointer"
                                                    >
                                                        -
                                                    </button>
                                                    <input
                                                        type="text"
                                                        inputmode="decimal"
                                                        :inputmode="isPieceUnit(item.service_id) ? 'numeric' : 'decimal'"
                                                        :id="index === 0 ? 'weight' : null"
                                                        :name="'items[' + index + '][weight]'"
                                                        :aria-label="'Berat atau kuantitas item #' + (index + 1)"
                                                        x-model="item.weight"
                                                        data-pos-quantity
                                                        @blur="item.quantityTouched = true; if (!getItemQuantityError(item)) item.weight = formatInputQuantity(parseWeight(item.weight), item.service_id)"
                                                        :aria-invalid="(item.quantityTouched || quantitySubmitted) && getItemQuantityError(item) ? 'true' : null"
                                                        :aria-describedby="(item.quantityTouched || quantitySubmitted) && getItemQuantityError(item) ? 'quantity-error-' + index : null"
                                                        placeholder="0,00"
                                                        class="min-h-11 w-full border-0 p-1 text-center font-mono text-base font-bold tabular-nums text-slate-900 focus:outline-none sm:text-sm"
                                                    />
                                                    <span class="pr-2 text-xs font-semibold text-slate-500 sm:text-sm" x-text="getItemUnitLabel(item.service_id)"></span>
                                                    <button
                                                        type="button"
                                                        @click="stepWeight(index, 1)"
                                                        :aria-label="getStepAriaLabel(item.service_id, 'Tambah')"
                                                        class="inline-flex min-h-11 min-w-11 items-center justify-center text-sm font-bold text-slate-600 transition hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 cursor-pointer"
                                                    >
                                                        +
                                                    </button>
                                                </div>

                                                <p x-show="(item.quantityTouched || quantitySubmitted) && getItemQuantityError(item)" x-cloak
                                                   :id="'quantity-error-' + index" x-text="getItemQuantityError(item)"
                                                   aria-live="polite" class="text-xs font-semibold text-rose-700"></p>

                                                {{-- Indikator Minimum Charge (CR-03 / BUG-08) --}}
                                                <template x-if="isMinimumOrderApplied(item)">
                                                    <p class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800">
                                                        Dikenai tagihan minimum
                                                        <span class="font-mono font-bold tabular-nums" x-text="formatWeight(getMinimumOrder(getService(item.service_id))) + ' ' + getItemUnitLabel(item.service_id)"></span>
                                                        (berat fisik tetap dicatat).
                                                    </p>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            @error('items')
                                <p role="alert" class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Section 3: Ringkasan Kalkulasi & Total --}}
                        <div class="space-y-2 rounded-xl border border-brand-200/80 bg-brand-50/40 p-4">
                            <div class="flex items-center justify-between text-sm text-slate-600">
                                <span>Total Berat / Kuantitas:</span>
                                <span class="font-mono font-bold tabular-nums text-slate-900" x-text="getWeightSummary()">0,00 Kg</span>
                            </div>
                            <div class="flex items-center justify-between text-sm text-slate-600">
                                <span>Estimasi Pengerjaan:</span>
                                <div class="flex items-center gap-1.5">
                                    <template x-if="hasExpressItem()">
                                        <span class="inline-flex items-center gap-0.5 rounded border border-amber-300 bg-amber-100 px-1.5 py-0.5 text-xs font-bold text-amber-800">
                                            <x-lucide-zap class="size-3" aria-hidden="true" /> KILAT
                                        </span>
                                    </template>
                                    <span class="font-mono font-bold tabular-nums text-slate-900" x-text="getMaxDuration() + ' Jam'">0 Jam</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between border-t border-brand-200/80 pt-2.5">
                                <span class="text-sm font-bold text-slate-800">Total Tagihan:</span>
                                <span class="font-mono text-2xl font-bold tabular-nums text-brand-800 sm:text-3xl" x-text="formatRupiah(getTotalAmount())">Rp 0</span>
                            </div>
                        </div>

                        {{-- Section 3.5: Opsi Pembayaran Kasir --}}
                        <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold text-slate-800">Pembayaran Kasir</span>
                                <span class="text-xs font-semibold text-slate-500">Pilih status bayar</span>
                            </div>

                            {{-- Pilihan Opsi Pembayaran --}}
                            <div class="grid grid-cols-3 gap-1.5 rounded-xl bg-slate-200/70 p-1 text-xs font-semibold text-slate-700 sm:text-sm" role="group" aria-label="Status pembayaran kasir">
                                <button
                                    type="button"
                                    @click="paymentChoice = 'unpaid'; dpAmount = ''"
                                    :aria-pressed="(paymentChoice === 'unpaid').toString()"
                                    :class="paymentChoice === 'unpaid' ? 'bg-white text-slate-900 font-bold' : 'hover:text-slate-900'"
                                    class="min-h-10 pointer-coarse:min-h-11 rounded-lg px-1.5 py-1.5 text-center transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                >
                                    Bayar Nanti
                                </button>
                                <button
                                    type="button"
                                    @click="paymentChoice = 'full'; dpAmount = ''"
                                    :aria-pressed="(paymentChoice === 'full').toString()"
                                    :class="paymentChoice === 'full' ? 'bg-emerald-700 text-white font-bold' : 'hover:text-slate-900'"
                                    class="min-h-10 pointer-coarse:min-h-11 rounded-lg px-1.5 py-1.5 text-center transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                >
                                    Bayar Lunas
                                </button>
                                <button
                                    type="button"
                                    @click="paymentChoice = 'dp'"
                                    :aria-pressed="(paymentChoice === 'dp').toString()"
                                    :class="paymentChoice === 'dp' ? 'bg-amber-600 text-white font-bold' : 'hover:text-slate-900'"
                                    class="min-h-10 pointer-coarse:min-h-11 rounded-lg px-1.5 py-1.5 text-center transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                >
                                    Bayar DP
                                </button>
                            </div>

                            {{-- Hidden input pay_now & payment_choice --}}
                            <input type="hidden" name="pay_now" :value="paymentChoice !== 'unpaid' ? '1' : '0'" />
                            <input type="hidden" name="payment_choice" :value="paymentChoice" />

                            {{-- Detail Metode Pembayaran jika Bayar Sekarang --}}
                            <div x-show="paymentChoice !== 'unpaid'" x-cloak class="space-y-3 pt-1">
                                <fieldset>
                                    <legend class="mb-1.5 block text-xs font-bold text-slate-700 sm:text-sm">
                                        Metode Pembayaran
                                    </legend>
                                    <div class="grid grid-cols-3 gap-2">
                                        <template x-for="m in ['Tunai', 'QRIS', 'Transfer']" :key="m">
                                            <label
                                                class="flex min-h-10 pointer-coarse:min-h-11 cursor-pointer items-center justify-center gap-1.5 rounded-lg border py-1.5 text-xs font-bold select-none transition has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-600 sm:text-sm"
                                                :class="paymentMethod === m ? 'border-brand-600 bg-brand-50 text-brand-800' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300'"
                                            >
                                                <input
                                                    type="radio"
                                                    name="payment_method"
                                                    :value="m"
                                                    x-model="paymentMethod"
                                                    class="sr-only"
                                                />
                                                <span x-text="m"></span>
                                            </label>
                                        </template>
                                    </div>
                                </fieldset>

                                {{-- Unggah Bukti Pembayaran Non-Tunai --}}
                                <div
                                    x-show="paymentMethod === 'QRIS' || paymentMethod === 'Transfer'"
                                    x-cloak
                                    class="space-y-3 rounded-xl border border-brand-200 bg-brand-50/50 p-3.5"
                                >
                                    <label for="payment-proof" class="block text-sm font-bold text-slate-800">
                                        Bukti Pembayaran <span class="text-rose-600" aria-hidden="true">*</span>
                                    </label>
                                    <div>
                                        <input
                                            type="file"
                                            id="payment-proof"
                                            name="payment_proof"
                                            accept=".jpg,.jpeg,.png,.webp"
                                            class="peer sr-only"
                                            aria-describedby="payment-proof-help payment-proof-error"
                                            :aria-invalid="proofFileError ? 'true' : 'false'"
                                            :required="paymentChoice !== 'unpaid' && (paymentMethod === 'QRIS' || paymentMethod === 'Transfer')"
                                            @change="handleProofFile($event)"
                                        />
                                        <label
                                            for="payment-proof"
                                            class="flex min-h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-brand-300 bg-white px-4 py-4 text-sm font-bold text-brand-700 transition hover:bg-brand-50 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600"
                                        >
                                            <x-lucide-upload-cloud class="size-5" aria-hidden="true" />
                                            <span>Pilih File / Upload Bukti</span>
                                        </label>
                                    </div>

                                    <p id="payment-proof-error" x-show="proofFileError" x-text="proofFileError" x-cloak role="alert" class="text-xs font-semibold text-rose-700"></p>

                                    {{-- Preview bukti pembayaran --}}
                                    <div
                                        x-show="proofPreviewUrl"
                                        x-cloak
                                        class="rounded-xl border border-slate-200 bg-white p-3"
                                    >
                                        <div class="flex items-center justify-between gap-3">
                                            <div class="flex min-w-0 items-center gap-3">
                                                <img
                                                    :src="proofPreviewUrl"
                                                    :alt="'Pratinjau ' + proofFileName"
                                                    class="size-12 shrink-0 rounded-lg border border-slate-200 object-cover"
                                                />
                                                <div class="min-w-0">
                                                    <p class="text-xs font-bold text-slate-800 sm:text-sm">Foto berhasil dipilih</p>
                                                    <p class="truncate text-xs text-slate-500" x-text="proofFileName"></p>
                                                </div>
                                            </div>

                                            <button
                                                type="button"
                                                @click="clearProofFile()"
                                                class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 transition hover:bg-rose-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-rose-600 cursor-pointer"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </div>

                                    <p id="payment-proof-help" class="text-xs text-slate-500">
                                        Format JPG, JPEG, PNG, WEBP. Maksimal 5 MB.
                                    </p>

                                    {{-- Konfirmasi kasir: tanpa centang, bukti masuk antrean verifikasi mutasi Owner --}}
                                    <div class="border-t border-brand-200/70 pt-2">
                                        <label class="flex cursor-pointer items-start gap-2.5 select-none">
                                            <input
                                                type="checkbox"
                                                name="is_confirmed"
                                                value="1"
                                                x-model="isConfirmed"
                                                class="mt-0.5 size-4 rounded border-slate-300 text-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                            />
                                            <span class="text-xs leading-snug font-medium text-slate-700">
                                                <strong class="font-bold text-slate-900">Dana sudah masuk ke rekening outlet.</strong>
                                                <span class="mt-0.5 block text-slate-600">
                                                    Centang agar status langsung <em>Terverifikasi</em>.
                                                    Biarkan kosong jika mutasi perlu diverifikasi Owner (masuk antrean "Menunggu").
                                                </span>
                                            </span>
                                        </label>
                                    </div>
                                </div>

                                {{-- Input Nominal DP jika memilih DP --}}
                                <div x-show="paymentChoice === 'dp'" x-cloak>
                                    <div class="mb-1 flex items-center justify-between gap-2">
                                        <label for="payment_amount" class="text-xs font-bold text-slate-700 sm:text-sm">Nominal DP (Uang Muka)</label>
                                        <span class="font-mono text-xs font-bold tabular-nums text-amber-800 sm:text-sm" x-text="'Maks. ' + formatRupiah(getTotalAmount())"></span>
                                    </div>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm font-bold text-slate-500">Rp</span>
                                        <input
                                            type="number"
                                            id="payment_amount"
                                            name="payment_amount"
                                            inputmode="numeric"
                                            x-model="dpAmount"
                                            :disabled="paymentChoice !== 'dp'"
                                            :required="paymentChoice === 'dp'"
                                            min="1000"
                                            :max="Math.max(0, getTotalAmount() - 1000)"
                                            placeholder="Contoh: 20000"
                                            class="min-h-11 w-full rounded-xl border border-slate-300 bg-white pl-9 pr-3 font-mono text-base font-bold tabular-nums text-slate-900 placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Section 4: Tombol Simpan Transaksi --}}
                        <div class="pt-2">
                            <button
                                type="submit"
                                id="btn-submit-transaction"
                                :disabled="isSubmitting"
                                data-tooltip="Pintasan keyboard: Ctrl+Enter atau F9"
                                class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 text-sm font-bold text-white transition-colors hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:pointer-events-none disabled:opacity-60 cursor-pointer"
                            >
                                <svg x-show="isSubmitting" x-cloak class="size-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                </svg>
                                <x-lucide-check-circle x-show="! isSubmitting" class="size-5 text-brand-200" aria-hidden="true" />
                                <span x-text="isSubmitting ? 'Menyimpan transaksi...' : 'Simpan Transaksi (Cetak Struk)'">Simpan Transaksi (Cetak Struk)</span>
                            </button>
                            <p class="mt-2 text-center text-xs text-slate-500">
                                Nomor nota unik dan riwayat pengerjaan otomatis dibuat oleh sistem.
                            </p>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Floating Bottom Bar untuk Layar Mobile & Tablet (lg:hidden) --}}
        <div
            x-cloak
            x-show="getTotalAmount() > 0 && !quickCustomerModalOpen"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-full"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-full"
            class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-20 m-0! border-t border-slate-200 bg-white py-3 pl-[max(1rem,env(safe-area-inset-left))] pr-[max(1rem,env(safe-area-inset-right))] sm:px-6 lg:hidden"
        >
            <div class="mx-auto flex max-w-3xl items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-slate-500">
                        <span class="whitespace-nowrap font-medium text-slate-700" x-text="items.filter(i => i.service_id).length + ' Layanan'"></span>
                        <span aria-hidden="true">&middot;</span>
                        <span class="whitespace-nowrap font-mono font-semibold tabular-nums" x-text="getWeightSummary()"></span>
                    </div>
                    <p class="truncate font-mono text-base font-bold tracking-tight tabular-nums text-brand-700" x-text="formatRupiah(getTotalAmount())"></p>
                </div>
                <a
                    href="#kasir-ticket-panel"
                    class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-brand-700 px-3.5 py-2.5 text-sm font-bold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:px-4"
                >
                    <x-lucide-receipt class="size-4 shrink-0" aria-hidden="true" />
                    <span class="sm:hidden">Lihat Nota</span>
                    <span class="hidden sm:inline">Lihat Nota & Bayar</span>
                </a>
            </div>
        </div>

        {{-- Drawer Tambah Pelanggan Cepat (AJAX Quick Add) Menggunakan <x-ui.sheet> --}}
        <x-ui.sheet
            id="modal-quick-customer"
            show="quickCustomerModalOpen"
            title="Tambah Pelanggan Baru"
            description="Daftarkan pelanggan baru langsung tanpa keluar dari kasir POS."
            maxWidth="lg"
        >
            {{-- Container Error Validasi AJAX --}}
            <div id="quick-customer-errors" role="alert" class="mb-4 hidden rounded-xl border border-rose-200 bg-rose-50/80 p-3 text-xs text-rose-800 sm:text-sm">
                <div class="flex items-center gap-1.5 font-semibold">
                    <x-lucide-alert-circle class="size-4 shrink-0 text-rose-600" aria-hidden="true" />
                    <span>Gagal menyimpan data pelanggan:</span>
                </div>
                <ul id="quick-customer-errors-list" class="mt-1 list-inside list-disc space-y-0.5 pl-2 font-normal"></ul>
            </div>

            <form id="form-quick-customer" onsubmit="submitQuickCustomer(event)" class="space-y-4" novalidate>
                <div>
                    <label for="quick_customer_name" class="block text-sm font-bold text-slate-700">
                        Nama Pelanggan <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <div class="relative mt-1.5">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                            <x-lucide-user class="size-4" aria-hidden="true" />
                        </div>
                        <input
                            type="text"
                            id="quick_customer_name"
                            name="name"
                            required
                            autocomplete="name"
                            placeholder="Contoh: Budi Santoso"
                            class="min-h-11 w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-base text-slate-900 placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                        />
                    </div>
                </div>

                <div>
                    <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                        <label for="quick_customer_phone" class="text-sm font-bold text-slate-700">Nomor Telepon / WhatsApp&nbsp;<span class="text-rose-600" aria-hidden="true">*</span></label>
                        <span class="whitespace-nowrap text-xs text-slate-500">10-14 digit (08 / +628)</span>
                    </div>
                    <div class="relative mt-1.5">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                            <x-lucide-phone class="size-4" aria-hidden="true" />
                        </div>
                        <input
                            type="tel"
                            id="quick_customer_phone"
                            maxlength="24"
                            name="phone"
                            inputmode="tel"
                            autocomplete="tel"
                            required
                            placeholder="081234567890"
                            class="min-h-11 w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 font-mono text-base tabular-nums text-slate-900 placeholder:font-sans placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                        />
                    </div>
                </div>

                <div>
                    <label for="quick_customer_address" class="block text-sm font-bold text-slate-700">
                        Alamat <span class="font-normal text-slate-500">(Opsional)</span>
                    </label>
                    <div class="relative mt-1.5">
                        <div class="pointer-events-none absolute left-0 top-3 flex items-center pl-3.5 text-slate-500">
                            <x-lucide-map-pin class="size-4" aria-hidden="true" />
                        </div>
                        <textarea
                            id="quick_customer_address"
                            name="address"
                            rows="2"
                            autocomplete="street-address"
                            placeholder="Contoh: Jl. Merdeka No. 10, RT 02/05"
                            class="w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-10 pr-3.5 text-base text-slate-900 placeholder:text-slate-500 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                        ></textarea>
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-end">
                    <button
                        type="button"
                        @click="quickCustomerModalOpen = false"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:w-auto cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        id="btn-save-quick-customer"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:w-auto cursor-pointer"
                    >
                        <svg id="btn-save-quick-customer-spinner" class="hidden size-3.5 animate-spin text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <x-lucide-check class="size-4" aria-hidden="true" />
                        <span id="btn-save-quick-customer-text">Simpan &amp; Pilih</span>
                    </button>
                </div>
            </form>
        </x-ui.sheet>
    </div>

    <script>
        // Generator UUID v4 dengan RFC 4122 fallback
        function generateUuidV4() {
            if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
                return crypto.randomUUID();
            }
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
                var r = Math.random() * 16 | 0, v = c === 'x' ? r : (r & 0x3 | 0x8);
                return v.toString(16);
            });
        }

        // Alpine POS Manager
        function posTransactionManager() {
            return {
                idempotencyKey: generateUuidV4(),
                selectedCategory: 'all',
                searchQuery: '',
                isSubmitting: false,
                quantitySubmitted: false,
                quickCustomerModalOpen: false,
                items: @json(old('items', [])),
                servicesList: @json($services),
                servicesMap: @json($services->keyBy('id')),
                paymentChoice: @js(old('payment_choice', old('pay_now') ? (old('payment_amount') ? 'dp' : 'full') : 'unpaid')),
                paymentMethod: @js(old('payment_method', 'Tunai')),
                isConfirmed: @js((bool) old('is_confirmed', false)),
                proofPreviewUrl: null,
                proofFileName: '',
                proofFileError: '',
                dpAmount: @js(old('payment_amount', '')),

                init() {
                    window.addEventListener('pageshow', (event) => {
                        if (history.state?.posSubmitted || (event.persisted && this.isSubmitting)) {
                            this.isSubmitting = true;
                            history.replaceState({ ...history.state, posSubmitted: false }, '');
                            window.location.replace(@js(route($currentRoutePrefix.'.transactions.create')));
                        }
                    });

                    window.addEventListener('keydown', (e) => {
                        if (e.isComposing || e.keyCode === 229) {
                            return;
                        }

                        const noModifier = !e.altKey && !e.ctrlKey && !e.metaKey && !e.shiftKey;
                        const activeEl = document.activeElement;
                        const isTypingField = ['INPUT', 'TEXTAREA', 'SELECT'].includes(activeEl?.tagName)
                            || activeEl?.isContentEditable;

                        // Escape -> Tutup Drawer Pelanggan jika sedang terbuka
                        if (e.key === 'Escape' && this.quickCustomerModalOpen) {
                            e.preventDefault();
                            this.closeCustomerModal();
                            return;
                        }

                        // Ctrl+Enter / Cmd+Enter atau F9 (tanpa modifier) -> Simpan Transaksi / Simpan Pelanggan Baru
                        if ((noModifier && e.key === 'F9') || ((e.ctrlKey || e.metaKey) && !e.altKey && e.key === 'Enter')) {
                            e.preventDefault();
                            e.stopPropagation();

                            if (this.quickCustomerModalOpen) {
                                const custForm = document.getElementById('form-quick-customer');
                                const custBtn = document.getElementById('btn-save-quick-customer');
                                if (custForm && custBtn && !custBtn.disabled) {
                                    if (typeof custForm.requestSubmit === 'function') {
                                        custForm.requestSubmit(custBtn);
                                    } else {
                                        custBtn.click();
                                    }
                                }
                                return;
                            }

                            const form = document.getElementById('transaction-form');
                            const submitBtn = document.getElementById('btn-submit-transaction');
                            if (form && !this.isSubmitting) {
                                if (typeof form.requestSubmit === 'function') {
                                    form.requestSubmit(submitBtn || undefined);
                                } else if (submitBtn && !submitBtn.disabled) {
                                    submitBtn.click();
                                }
                            }
                            return;
                        }

                        // Kunci pintasan POS belakang saat drawer Pelanggan Baru sedang terbuka
                        if (this.quickCustomerModalOpen) {
                            return;
                        }

                        // Alt+P (tanpa Ctrl/Meta) -> Buka Drawer Pelanggan Baru
                        // Sengaja tidak membajak Ctrl+P / Cmd+P agar fungsi cetak browser tetap normal
                        if ((e.altKey && !e.ctrlKey && !e.metaKey && (e.key === 'p' || e.key === 'P'))) {
                            e.preventDefault();
                            e.stopPropagation();
                            this.openCustomerModal();
                            return;
                        }

                        // / (di luar input) atau F1 (tanpa modifier) -> Fokus Kolom Cari Layanan (jika tampil)
                        if ((noModifier && e.key === 'F1') || (noModifier && e.key === '/' && !isTypingField)) {
                            const searchInput = document.getElementById('service-search-input');
                            if (searchInput) {
                                e.preventDefault();
                                e.stopPropagation();
                                searchInput.focus();
                                searchInput.select();
                            }
                        }
                    });

                    window.addEventListener('open-quick-customer-modal', () => {
                        this.openCustomerModal();
                    });

                    window.addEventListener('close-quick-customer-modal', () => {
                        this.closeCustomerModal();
                    });
                },

                handleProofFile(event) {
                    const file = event.target.files?.[0] ?? null;
                    this.proofFileError = '';

                    if (!file) {
                        this.clearProofFile(false);
                        return;
                    }

                    if (file.size > 5 * 1024 * 1024) {
                        this.proofFileError = 'Ukuran foto maksimal 5 MB.';
                        event.target.value = '';
                        this.clearProofFile(false);
                        return;
                    }

                    if (!file.type.startsWith('image/')) {
                        this.proofFileError = 'Berkas harus berupa gambar (JPG, PNG, atau WEBP).';
                        event.target.value = '';
                        this.clearProofFile(false);
                        return;
                    }

                    if (this.proofPreviewUrl) {
                        URL.revokeObjectURL(this.proofPreviewUrl);
                    }

                    this.proofPreviewUrl = URL.createObjectURL(file);
                    this.proofFileName = file.name;
                },

                clearProofFile(resetInput = true) {
                    if (this.proofPreviewUrl) {
                        URL.revokeObjectURL(this.proofPreviewUrl);
                        this.proofPreviewUrl = null;
                    }
                    this.proofFileName = '';
                    if (resetInput) {
                        this.proofFileError = '';
                        const input = document.getElementById('payment-proof');
                        if (input) input.value = '';
                    }
                },

                openCustomerModal() {
                    this.quickCustomerModalOpen = true;
                    const errBox = document.getElementById('quick-customer-errors');
                    if (errBox) errBox.classList.add('hidden');
                    const errList = document.getElementById('quick-customer-errors-list');
                    if (errList) errList.replaceChildren();
                    const form = document.getElementById('form-quick-customer');
                    if (form) form.reset();
                    setTimeout(() => {
                        const nameInput = document.getElementById('quick_customer_name');
                        if (nameInput) nameInput.focus();
                    }, 120);
                },

                closeCustomerModal() {
                    this.quickCustomerModalOpen = false;
                },

                get filteredServices() {
                    let list = this.servicesList;

                    if (this.selectedCategory === 'express') {
                        list = list.filter(s => Boolean(s.is_express) || s.service_type === 'express');
                    } else if (this.selectedCategory === 'kiloan') {
                        list = list.filter(s => (s.unit || 'kg') === 'kg');
                    } else if (this.selectedCategory === 'satuan') {
                        list = list.filter(s => s.unit === 'pcs');
                    } else if (this.selectedCategory === 'khusus') {
                        list = list.filter(s => s.service_type === 'khusus');
                    }

                    if (this.searchQuery && this.searchQuery.trim() !== '') {
                        const q = this.searchQuery.toLowerCase();
                        list = list.filter(s => s.name.toLowerCase().includes(q) || (s.description && s.description.toLowerCase().includes(q)));
                    }
                    return list;
                },

                getItemUnitLabel(serviceId) {
                    let s = this.getService(serviceId);
                    if (!s) return 'Kg';
                    if (s.unit === 'pcs') return 'Pcs';
                    if (s.unit === 'meter') return 'M²';
                    return 'Kg';
                },

                hasExpressItem() {
                    return this.items.some(item => {
                        let s = this.getService(item.service_id);
                        return s && (Boolean(s.is_express) || s.service_type === 'express');
                    });
                },

                parseWeight(raw) {
                    if (raw === null || raw === undefined || raw === '') return 0;
                    const str = String(raw).trim();
                    if (!/^[0-9]+(?:[.,][0-9]+)?$/.test(str)) return 0;
                    const num = Number(str.replace(',', '.'));
                    if (!Number.isFinite(num) || num <= 0) return 0;
                    return Math.round(num * 100) / 100;
                },

                formatWeight(val) {
                    const num = Number(val) || 0;
                    return new Intl.NumberFormat('id-ID', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2,
                    }).format(num);
                },

                selectServiceCard(service) {
                    const existingIndex = this.items.findIndex(i => String(i.service_id) === String(service.id));
                    if (existingIndex !== -1) {
                        let currentWeight = this.parseWeight(this.items[existingIndex].weight);
                        this.items[existingIndex].weight = this.formatInputQuantity(currentWeight + 1, service.id);
                    } else {
                        const initialWeight = this.formatInputQuantity(Math.max(1, this.getMinimumOrder(service)), service.id);
                        const emptyIndex = this.items.findIndex(i => (!i.service_id || i.service_id === '') && this.parseWeight(i.weight) <= 0);
                        if (emptyIndex !== -1) {
                            this.items[emptyIndex].service_id = service.id;
                            this.items[emptyIndex].weight = initialWeight;
                        } else {
                            this.items.push({ service_id: service.id, weight: initialWeight });
                        }
                    }
                },

                getItemInCart(serviceId) {
                    return this.items.find(i => String(i.service_id) === String(serviceId));
                },

                removeItem(index) {
                    this.items.splice(index, 1);
                },

                isPieceUnit(serviceId) {
                    return this.getService(serviceId)?.unit === 'pcs';
                },

                formatInputQuantity(quantity, serviceId) {
                    return this.isPieceUnit(serviceId) ? String(quantity).replace('.', ',') : Number(quantity).toFixed(2).replace('.', ',');
                },

                getStepAriaLabel(serviceId, action) {
                    return `${action} ${this.isPieceUnit(serviceId) ? '1' : '0,5'} ${this.getItemUnitLabel(serviceId)}`;
                },

                getCartQuantityForService(serviceId) {
                    return this.items.reduce((total, item) => String(item.service_id) === String(serviceId)
                        ? total + this.parseWeight(item.weight)
                        : total, 0);
                },

                getItemQuantityError(item) {
                    if (!item.service_id) return '';
                    const raw = String(item.weight ?? '').trim();
                    if (!raw) return 'Kuantitas wajib diisi.';
                    if (!/^-?[0-9]+(?:[.,][0-9]+)?$/.test(raw)) return 'Kuantitas harus berupa angka.';
                    if (/[.,][0-9]{3,}$/.test(raw)) return 'Kuantitas maksimal dua angka desimal.';
                    if (this.parseWeight(raw) <= 0) return 'Kuantitas harus lebih dari 0.';
                    if (this.isPieceUnit(item.service_id) && !Number.isInteger(Number(raw.replace(',', '.')))) {
                        return 'Kuantitas Pcs harus bilangan bulat.';
                    }
                    return '';
                },

                handleQuantitySubmit(event) {
                    this.quantitySubmitted = true;
                    const invalidIndex = this.items.findIndex(item => this.getItemQuantityError(item));
                    if (invalidIndex !== -1 || this.isSubmitting) {
                        event.preventDefault();
                        if (invalidIndex !== -1) event.currentTarget.querySelectorAll('[data-pos-quantity]')[invalidIndex]?.focus();
                        return;
                    }
                    this.isSubmitting = true;
                    history.replaceState({ ...history.state, posSubmitted: true }, '');
                },

                stepWeight(index, direction) {
                    const item = this.items[index];
                    const step = this.isPieceUnit(item.service_id) ? 1 : 0.5;
                    const current = this.parseWeight(item.weight);
                    const updated = Math.max(0, Math.round((current + step * direction) * 100) / 100);
                    item.weight = this.formatInputQuantity(updated, item.service_id);
                    item.quantityTouched = true;
                },

                getService(id) {
                    if (!id) return null;
                    return this.servicesMap[id] || null;
                },

                getMinimumOrder(service) {
                    const minOrder = parseFloat(service?.minimum_order);
                    if (!Number.isFinite(minOrder) || minOrder <= 0) return 0;
                    return Math.round(minOrder * 100) / 100;
                },

                isMinimumOrderApplied(item) {
                    if (!item || !item.service_id) return false;
                    const service = this.getService(item.service_id);
                    const weight = this.parseWeight(item.weight);
                    const minOrder = this.getMinimumOrder(service);
                    return minOrder > 0 && weight > 0 && weight < minOrder;
                },

                getBillableWeight(item) {
                    if (!item || !item.service_id) return 0;
                    const service = this.getService(item.service_id);
                    const weight = this.parseWeight(item.weight);
                    if (!service || weight <= 0) return 0;
                    const minOrder = this.getMinimumOrder(service);
                    return minOrder > 0 && weight < minOrder ? minOrder : weight;
                },

                getSubtotal(item) {
                    if (!item || !item.service_id) return 0;
                    let s = this.getService(item.service_id);
                    let billable = this.getBillableWeight(item);
                    if (!s || billable <= 0) return 0;
                    return Math.round(billable * parseFloat(s.price) * 100) / 100;
                },

                getTotalAmount() {
                    return Math.round(this.items.reduce((sum, item) => sum + this.getSubtotal(item), 0) * 100) / 100;
                },

                getTotalWeight() {
                    return Math.round(this.items.reduce((sum, item) => sum + this.parseWeight(item.weight), 0) * 100) / 100;
                },

                getWeightSummary() {
                    const totals = {};
                    for (const item of this.items) {
                        const w = this.parseWeight(item.weight);
                        if (w <= 0) continue;
                        const label = this.getItemUnitLabel(item.service_id);
                        totals[label] = Math.round(((totals[label] || 0) + w) * 100) / 100;
                    }
                    const parts = Object.entries(totals).map(([label, total]) => this.formatWeight(total) + ' ' + label);
                    return parts.length ? parts.join(' + ') : this.formatWeight(0) + ' Kg';
                },

                getMaxDuration() {
                    let max = 0;
                    for (let item of this.items) {
                        let s = this.getService(item.service_id);
                        if (s && s.estimated_duration > max) {
                            max = s.estimated_duration;
                        }
                    }
                    return max;
                },

                formatRupiah(val) {
                    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val);
                }
            };
        }

        // Skrip halaman dapat dijalankan lagi saat kembali ke POS melalui Livewire.
        var customersDirectory = @js((object) $customerDirectory->all());

        function getCustomerInitials(name) {
            if (!name) return 'PL';
            const parts = name.trim().split(/\s+/);
            if (parts.length >= 2) {
                return (parts[0][0] + parts[1][0]).toUpperCase();
            }
            return name.substring(0, 2).toUpperCase();
        }

        function updateCustomerPreview(customerId) {
            const card = document.getElementById('customer-preview-card');
            const strId = customerId ? String(customerId) : '';

            if (!strId || !customersDirectory[strId]) {
                if (card) card.classList.add('hidden');
                return;
            }

            const cust = customersDirectory[strId];
            const nameEl = document.getElementById('preview-name');
            const phoneEl = document.getElementById('preview-phone');
            const addressEl = document.getElementById('preview-address');
            const avatarEl = document.getElementById('preview-avatar');

            if (nameEl) nameEl.textContent = cust.name;
            if (phoneEl) phoneEl.textContent = cust.phone;
            if (avatarEl) avatarEl.textContent = getCustomerInitials(cust.name);

            if (addressEl) {
                if (cust.address && cust.address.trim() !== '') {
                    addressEl.textContent = cust.address;
                    addressEl.classList.remove('italic', 'text-slate-500');
                    addressEl.classList.add('text-slate-600');
                } else {
                    addressEl.textContent = 'Alamat belum diisi';
                    addressEl.classList.add('italic', 'text-slate-500');
                    addressEl.classList.remove('text-slate-600');
                }
            }

            if (card) card.classList.remove('hidden');
        }

        function closeCustomerOptions() {
            const search = document.getElementById('customer-search');
            document.getElementById('customer-search-options').hidden = true;
            document.getElementById('customer-search-status').textContent = '';
            search.setAttribute('aria-expanded', 'false');
            search.removeAttribute('aria-activedescendant');
        }

        function setSelectedCustomer(customerId) {
            const search = document.getElementById('customer-search');
            const customer = Object.hasOwn(customersDirectory, customerId) ? customersDirectory[customerId] : null;

            document.getElementById('customer_id').value = customer?.id ?? '';
            search.value = customer ? `${customer.name} (${customer.phone ?? ''})` : '';
            search.setCustomValidity(customer ? '' : 'Pilih pelanggan dari daftar');
            search.dispatchEvent(new Event('change', { bubbles: true }));
            updateCustomerPreview(customer?.id);
            closeCustomerOptions();
        }

        function resetCustomerSelection() {
            setSelectedCustomer('');
            document.getElementById('customer-search').focus();
        }

        function initializeCustomerSearch() {
            const search = document.getElementById('customer-search');
            const customerId = document.getElementById('customer_id');
            const list = document.getElementById('customer-search-options');
            const status = document.getElementById('customer-search-status');

            function renderCustomerOptions(query) {
                const nameQuery = query.trim().toLocaleLowerCase('id-ID');
                const phoneQuery = /^[+\d().\s-]+$/.test(query) ? query.replace(/\D/g, '') : '';
                const localPrefix = phoneQuery.startsWith('628') ? `0${phoneQuery.slice(2)}` : '';
                const customers = Object.values(customersDirectory)
                    .filter((customer) => {
                        const phone = customer.phone.replace(/\D/g, '');
                        return customer.name.toLocaleLowerCase('id-ID').includes(nameQuery)
                            || (phoneQuery && phone.includes(phoneQuery))
                            || (localPrefix && phone.startsWith(localPrefix));
                    })
                    .sort((left, right) => left.name.localeCompare(right.name, 'id-ID'));

                const options = customers.map((customer) => {
                    const option = document.createElement('li');
                    option.id = `customer-option-${customer.id}`;
                    option.dataset.customerId = customer.id;
                    option.setAttribute('role', 'option');
                    option.setAttribute('aria-selected', 'false');
                    option.className = 'cursor-pointer rounded-lg px-3 py-2 text-sm text-slate-800 hover:bg-slate-100 aria-selected:bg-brand-50';
                    option.textContent = `${customer.name} (${customer.phone ?? ''})`;
                    return option;
                });

                list.replaceChildren(...options);
                list.hidden = options.length === 0;
                search.setAttribute('aria-expanded', String(!list.hidden));
                search.removeAttribute('aria-activedescendant');
                status.textContent = options.length ? '' : 'Tidak ada pelanggan yang cocok';
            }

            setSelectedCustomer(customerId.value);
            search.addEventListener('focus', () => renderCustomerOptions(customerId.value ? '' : search.value));
            search.addEventListener('click', () => {
                if (list.hidden) {
                    renderCustomerOptions(customerId.value ? '' : search.value);
                }
            });
            search.addEventListener('input', () => {
                customerId.value = '';
                search.setCustomValidity('Pilih pelanggan dari daftar');
                updateCustomerPreview('');
                renderCustomerOptions(search.value);
            });
            search.addEventListener('blur', closeCustomerOptions);
            list.addEventListener('mousedown', (event) => event.preventDefault());
            list.addEventListener('click', (event) => {
                const option = event.target.closest('[role="option"]');
                if (option) {
                    setSelectedCustomer(option.dataset.customerId);
                }
            });

            search.addEventListener('keydown', (event) => {
                if (event.isComposing || event.keyCode === 229) {
                    return;
                }

                const activeOption = document.getElementById(search.getAttribute('aria-activedescendant'));
                if (event.key === 'Enter' && !event.ctrlKey && !event.metaKey) {
                    event.preventDefault();
                    if (activeOption) {
                        setSelectedCustomer(activeOption.dataset.customerId);
                    }
                } else if (event.key === 'Escape' && (!list.hidden || status.textContent)) {
                    event.preventDefault();
                    event.stopPropagation();
                    closeCustomerOptions();
                } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    if (list.hidden) {
                        renderCustomerOptions(customerId.value ? '' : search.value);
                    }

                    const options = Array.from(list.children);
                    if (options.length === 0) {
                        return;
                    }

                    const currentIndex = options.indexOf(activeOption);
                    const nextIndex = event.key === 'ArrowDown'
                        ? Math.min(currentIndex + 1, options.length - 1)
                        : (currentIndex < 0 ? options.length - 1 : Math.max(currentIndex - 1, 0));
                    const nextOption = options[nextIndex];
                    activeOption?.setAttribute('aria-selected', 'false');
                    nextOption.setAttribute('aria-selected', 'true');
                    search.setAttribute('aria-activedescendant', nextOption.id);
                    nextOption.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        initializeCustomerSearch();

        function openQuickCustomerModal() {
            window.dispatchEvent(new CustomEvent('open-quick-customer-modal'));
        }

        function closeQuickCustomerModal() {
            window.dispatchEvent(new CustomEvent('close-quick-customer-modal'));
        }

        async function submitQuickCustomer(event) {
            event.preventDefault();
            const btn = document.getElementById('btn-save-quick-customer');
            const spinner = document.getElementById('btn-save-quick-customer-spinner');
            const btnText = document.getElementById('btn-save-quick-customer-text');
            const errorBox = document.getElementById('quick-customer-errors');
            const errorList = document.getElementById('quick-customer-errors-list');

            const name = document.getElementById('quick_customer_name').value.trim();
            const phone = document.getElementById('quick_customer_phone').value.trim();
            const address = document.getElementById('quick_customer_address').value.trim();

            if (!name || !phone) {
                return;
            }

            btn.disabled = true;
            spinner.classList.remove('hidden');
            btnText.textContent = 'Menyimpan...';
            errorBox.classList.add('hidden');
            errorList.replaceChildren();

            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '{{ csrf_token() }}';

                const response = await fetch('{{ route("{$currentRoutePrefix}.customers.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        name: name,
                        phone: phone,
                        address: address,
                    }),
                });

                const data = await response.json();

                if (response.ok && data.success && data.customer) {
                    const cust = data.customer;
                    const strId = String(cust.id);
                    customersDirectory[strId] = cust;

                    setSelectedCustomer(strId);

                    closeQuickCustomerModal();
                } else if (response.status === 422 && data.errors) {
                    errorList.replaceChildren();
                    Object.values(data.errors).forEach(errArray => {
                        errArray.forEach(err => {
                            const li = document.createElement('li');
                            li.textContent = err;
                            errorList.appendChild(li);
                        });
                    });
                    errorBox.classList.remove('hidden');
                } else {
                    errorList.replaceChildren();
                    const li = document.createElement('li');
                    li.textContent = data.message || 'Gagal menyimpan data pelanggan.';
                    errorList.appendChild(li);
                    errorBox.classList.remove('hidden');
                }
            } catch (err) {
                errorList.replaceChildren();
                const li = document.createElement('li');
                li.textContent = 'Terjadi kesalahan koneksi. Silakan coba lagi.';
                errorList.appendChild(li);
                errorBox.classList.remove('hidden');
            } finally {
                btn.disabled = false;
                spinner.classList.add('hidden');
                btnText.textContent = 'Simpan & Pilih';
            }
        }
    </script>
</x-layouts::app>
