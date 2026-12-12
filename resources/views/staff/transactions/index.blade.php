@php
    $routePrefix = request()->routeIs('admin.*') ? 'admin' : 'staff';
    $currentStatus = request('status');
    $currentPayment = request('payment');
    $hasFilters = request()->query('date') === 'today' || request()->filled('search') || request()->filled('status') || request()->filled('payment');
    $allTransactionIds = $transactions->pluck('id')->all();
@endphp

<x-layouts::app title="Kelola Transaksi">

    <x-slot:actions>
        <x-ui.button
            :href="route($routePrefix . '.transactions.create')"
            size="sm"
            aria-label="Kasir POS"
            class="shrink-0 whitespace-nowrap gap-1.5"
        >
            <x-lucide-plus class="size-4 shrink-0" aria-hidden="true" />
            <span>Kasir POS</span>
            <kbd class="hidden rounded-md border border-brand-600/40 bg-brand-800/80 px-1.5 py-0.5 font-mono text-xs font-bold text-white lg:inline">F2</kbd>
        </x-ui.button>
    </x-slot>

    <div class="space-y-6 pb-4 lg:pb-0" x-data="{
        selectedIds: [],
        selectAll: false,
        allIds: {{ Js::from($allTransactionIds) }},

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

                if (noModifier && e.key === '/' && !isTypingField) {
                    e.preventDefault();
                    document.getElementById('search')?.focus();
                } else if (noModifier && e.key === 'F2' && !isTypingField) {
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
                @if (request()->query('date') === 'today')
                    <input type="hidden" name="date" value="today">
                @endif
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

        @if (request()->query('date') === 'today' || in_array($currentStatus, ['active', 'overdue'], true))
            <p class="text-sm font-semibold text-slate-700">
                Filter aktif: {{ request()->query('date') === 'today' ? 'Nota masuk hari ini' : ($currentStatus === 'active' ? 'Perlu dikerjakan' : 'Terlambat') }}
            </p>
        @endif

        {{-- Quick Status Filter Tabs --}}
        <nav aria-label="Filter status cucian" class="-mx-1 flex items-center gap-2 overflow-x-auto px-1 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0 sm:pb-0">
            @php
                $statusTabs = [
                    ['label' => 'Semua Nota', 'status' => null],
                    ['label' => 'Diterima', 'status' => 'Diterima'],
                    ['label' => 'Sedang Diproses', 'status' => 'Diproses'],
                    ['label' => 'Selesai', 'status' => 'Selesai'],
                    ['label' => 'Lewat Simpan (>14 Hari)', 'status' => 'unclaimed', 'count' => $unclaimedCount ?? 0],
                    ['label' => 'Diambil', 'status' => 'Diambil'],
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
                                @click="window.location.href = '{{ route($routePrefix . '.transactions.show', $transaction) }}'"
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
                                    <a
                                        href="{{ route($routePrefix . '.transactions.show', $transaction) }}"
                                        @click.stop
                                        class="rounded font-mono text-sm font-bold tracking-tight text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    >
                                        {{ $transaction->transaction_code }}
                                    </a>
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

                                {{-- Total & Pembayaran --}}
                                <td class="px-3 py-3.5">
                                    <x-ui.money :value="$transaction->total_amount" class="font-mono text-sm font-bold tabular-nums text-slate-900" />
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        <span @class([
                                            'inline-flex shrink-0 items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset',
                                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $paymentStatusValue === 'Lunas',
                                            'bg-amber-50 text-amber-800 ring-amber-600/25' => in_array($paymentStatusValue, ['DP', 'Perlu Refund'], true),
                                            'bg-slate-100 text-slate-700 ring-slate-500/20' => $paymentStatusValue === 'Dibatalkan',
                                            'bg-rose-50 text-rose-700 ring-rose-600/20' => ! in_array($paymentStatusValue, ['Lunas', 'DP', 'Perlu Refund', 'Dibatalkan'], true),
                                        ])>{{ $paymentStatusValue }}</span>

                                        @if ((float) $transaction->remaining_amount > 0)
                                            <span class="whitespace-nowrap font-mono text-xs font-bold tabular-nums text-rose-600">
                                                Sisa Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Status Operasional --}}
                                <td class="px-3 py-3.5">
                                    <span @class([
                                        'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset',
                                        'bg-sky-50 text-sky-700 ring-sky-600/20' => $statusValue === 'Diterima',
                                        'bg-amber-50 text-amber-800 ring-amber-600/25' => $statusValue === 'Diproses',
                                        'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $statusValue === 'Selesai',
                                        'bg-slate-100 text-slate-700 ring-slate-400/20' => $statusValue === 'Diambil',
                                        'bg-rose-50 text-rose-700 ring-rose-600/20' => $statusValue === 'Dibatalkan',
                                    ])>
                                        <span @class([
                                            'size-1.5 rounded-full',
                                            'bg-sky-500' => $statusValue === 'Diterima',
                                            'bg-amber-500 animate-pulse' => $statusValue === 'Diproses',
                                            'bg-emerald-500' => $statusValue === 'Selesai',
                                            'bg-slate-500' => $statusValue === 'Diambil',
                                            'bg-rose-500' => $statusValue === 'Dibatalkan',
                                        ]) aria-hidden="true"></span>
                                        <span>{{ $statusValue === 'Diproses' ? 'Sedang Diproses' : $statusValue }}</span>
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

                                {{-- Aksi --}}
                                <td class="whitespace-nowrap py-3.5 pl-3 pr-4 text-right" @click.stop>
                                    <x-ui.button
                                        :href="route($routePrefix . '.transactions.print', $transaction)"
                                        variant="secondary"
                                        size="xs"
                                        target="_blank"
                                        rel="noopener"
                                        title="Cetak struk"
                                        aria-label="Cetak struk {{ $transaction->transaction_code }}"
                                        class="px-2.5"
                                    >
                                        <x-lucide-printer class="size-3.5 text-slate-500" aria-hidden="true" />
                                        <span class="sr-only">Cetak Struk</span>
                                    </x-ui.button>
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
                        @click="window.location.href = '{{ route($routePrefix . '.transactions.show', $transaction) }}'"
                    >
                        {{-- Baris 1: Kode & Status Cucian --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a
                                    href="{{ route($routePrefix . '.transactions.show', $transaction) }}"
                                    @click.stop
                                    class="rounded font-mono text-sm font-bold tracking-tight text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                >
                                    {{ $transaction->transaction_code }}
                                </a>
                                <p class="mt-0.5 font-mono text-xs tabular-nums text-slate-500">
                                    {{ $transaction->created_at?->format('d M Y, H:i') }}
                                </p>
                            </div>
                            <span @class([
                                'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset',
                                'bg-sky-50 text-sky-700 ring-sky-600/20' => $statusValue === 'Diterima',
                                'bg-amber-50 text-amber-800 ring-amber-600/25' => $statusValue === 'Diproses',
                                'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $statusValue === 'Selesai',
                                'bg-slate-100 text-slate-700 ring-slate-400/20' => $statusValue === 'Diambil',
                                'bg-rose-50 text-rose-700 ring-rose-600/20' => $statusValue === 'Dibatalkan',
                            ])>{{ $statusValue === 'Diproses' ? 'Sedang Diproses' : $statusValue }}</span>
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
                                    <span @class([
                                        'inline-flex shrink-0 items-center whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset',
                                        'bg-emerald-50 text-emerald-700 ring-emerald-600/20' => $paymentStatusValue === 'Lunas',
                                        'bg-amber-50 text-amber-800 ring-amber-600/25' => in_array($paymentStatusValue, ['DP', 'Perlu Refund'], true),
                                        'bg-slate-100 text-slate-700 ring-slate-500/20' => $paymentStatusValue === 'Dibatalkan',
                                        'bg-rose-50 text-rose-700 ring-rose-600/20' => ! in_array($paymentStatusValue, ['Lunas', 'DP', 'Perlu Refund', 'Dibatalkan'], true),
                                    ])>{{ $paymentStatusValue }}</span>
                                    @if ((float) $transaction->remaining_amount > 0)
                                        <span class="whitespace-nowrap font-mono text-xs font-bold tabular-nums text-rose-600">
                                            Sisa: Rp {{ number_format($transaction->remaining_amount, 0, ',', '.') }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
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
                                    <span>Cetak Struk</span>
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
        {{-- Floating Bulk Action Bar --}}
        <div
            x-cloak
            x-show="selectedIds.length > 0"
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
