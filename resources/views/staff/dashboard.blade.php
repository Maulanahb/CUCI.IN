<x-layouts::app title="Dashboard Kasir & Operasional">
    <div
        class="space-y-6"
        x-data="{
            initShortcuts() {
                window.addEventListener('keydown', (e) => {
                    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) {
                        return;
                    }
                    if (e.key === 'F2') {
                        e.preventDefault();
                        window.location.href = '{{ route('staff.transactions.create') }}';
                    }
                });
            }
        }"
        x-init="initShortcuts()"
    >
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Meja Kasir</h1>
                <p class="mt-1.5 text-sm text-slate-600">
                    {{ now()->locale('id')->translatedFormat('l, d F Y') }}
                    <span class="mx-1 text-slate-500" aria-hidden="true">/</span>
                    {{ auth()->user()->name }}
                </p>
            </div>
            <div class="flex w-full items-center gap-2 sm:w-auto">
                <x-ui.button :href="route('transactions.lookup')" variant="secondary" class="flex-1 whitespace-nowrap sm:flex-initial">
                    <x-lucide-search class="size-4 shrink-0" aria-hidden="true" />
                    <span>Cek Nota</span>
                </x-ui.button>
                <x-ui.button :href="route('staff.transactions.create')" class="flex-1 whitespace-nowrap sm:flex-initial">
                    <x-lucide-plus class="size-4 shrink-0" aria-hidden="true" />
                    <span>Buka Kasir POS</span>
                    <kbd class="ml-1 hidden rounded border border-white/30 px-1.5 py-0.5 text-xs text-white sm:inline">F2</kbd>
                </x-ui.button>
            </div>
        </div>

        {{-- Strip Ringkasan KPI --}}
        <section aria-label="Ringkasan operasional" class="grid grid-cols-2 overflow-hidden rounded-2xl border border-slate-200 bg-white lg:grid-cols-4">
            <a href="{{ route('staff.transactions.index') }}" class="group border-b border-r border-slate-200 p-4 transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 sm:p-5 lg:border-b-0 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Nota masuk hari ini</p>
                <div class="mt-3 flex items-end justify-between gap-2 sm:mt-4">
                    <p class="text-2xl font-semibold tracking-tight tabular-nums text-slate-900 sm:text-3xl">
                        {{ number_format($stats['transactions_today'], 0, ',', '.') }}
                    </p>
                    <x-lucide-arrow-up-right class="mb-0.5 size-4 shrink-0 text-slate-500 group-hover:text-brand-700" aria-hidden="true" />
                </div>
                <p class="mt-1.5 text-xs text-slate-500">Transaksi baru hari ini</p>
            </a>

            <a href="{{ route('staff.transactions.index', ['status' => 'Diterima']) }}" class="group border-b border-slate-200 p-4 transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 sm:p-5 lg:border-b-0 lg:border-r lg:p-6">
                <p class="text-sm font-medium text-slate-600">Perlu dikerjakan</p>
                <div class="mt-3 flex items-end justify-between gap-2 sm:mt-4">
                    <p class="text-2xl font-semibold tracking-tight tabular-nums text-slate-900 sm:text-3xl">
                        {{ number_format($stats['in_progress'], 0, ',', '.') }}
                    </p>
                    <x-lucide-arrow-up-right class="mb-0.5 size-4 shrink-0 text-slate-500 group-hover:text-brand-700" aria-hidden="true" />
                </div>
                <p class="mt-1.5 text-xs text-slate-500">Diterima &amp; diproses</p>
            </a>

            <a href="{{ route('staff.transactions.index', ['status' => 'Selesai']) }}" class="group border-r border-slate-200 p-4 transition-colors hover:bg-emerald-50/40 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 sm:p-5 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Siap diambil</p>
                <div class="mt-3 flex items-end justify-between gap-2 sm:mt-4">
                    <p class="text-2xl font-semibold tracking-tight tabular-nums text-emerald-700 sm:text-3xl">
                        {{ number_format($stats['ready_for_pickup'], 0, ',', '.') }}
                    </p>
                    <x-lucide-arrow-up-right class="mb-0.5 size-4 shrink-0 text-slate-500 group-hover:text-emerald-700" aria-hidden="true" />
                </div>
                <p class="mt-1.5 text-xs text-slate-500">Menunggu pelanggan</p>
            </a>

            <a href="#antrean-prioritas" @class([
                'group p-4 transition-colors focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 sm:p-5 lg:p-6',
                'bg-rose-50 hover:bg-rose-100/70' => $stats['overdue'] > 0,
                'hover:bg-slate-50' => $stats['overdue'] === 0,
            ])>
                <p class="flex items-center gap-1.5 text-sm font-medium text-slate-600">
                    <x-lucide-alarm-clock class="size-4 shrink-0" aria-hidden="true" />
                    <span>Terlambat</span>
                </p>
                <div class="mt-3 flex items-end justify-between gap-2 sm:mt-4">
                    <p class="text-2xl font-semibold tracking-tight tabular-nums sm:text-3xl {{ $stats['overdue'] > 0 ? 'text-rose-700' : 'text-slate-900' }}">
                        {{ number_format($stats['overdue'], 0, ',', '.') }}
                    </p>
                    <x-lucide-arrow-down class="mb-0.5 size-4 shrink-0 text-slate-500" aria-hidden="true" />
                </div>
                <p class="mt-1.5 text-xs {{ $stats['overdue'] > 0 ? 'font-medium text-rose-700' : 'text-slate-500' }}">
                    {{ $stats['overdue'] > 0 ? 'Dahulukan pengerjaannya' : 'Tidak ada cucian terlambat' }}
                </p>
            </a>
        </section>

        {{-- Antrean Prioritas Pengerjaan --}}
        <section id="antrean-prioritas" class="scroll-mt-24 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 p-4 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <x-lucide-list-ordered class="size-4" aria-hidden="true" />
                        </div>
                        <div>
                            <h2 id="priority-queue-heading" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                                Antrean Prioritas Pengerjaan
                            </h2>
                            <p class="text-xs text-slate-500 sm:text-sm">
                                Dahulukan cucian yang melewati atau mendekati estimasi selesai.
                            </p>
                        </div>
                    </div>

                    <a
                        href="{{ route('staff.transactions.index') }}"
                        class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-sm"
                    >
                        <span>Semua Nota</span>
                        <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                    </a>
                </div>

                <nav aria-label="Filter status cucian" class="mt-4 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                    @foreach (['diterima' => 'Diterima', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'diambil' => 'Diambil'] as $statusKey => $statusLabel)
                        <a
                            href="{{ route('staff.transactions.index', ['status' => $statusLabel]) }}"
                            class="inline-flex min-h-11 items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-xs font-medium text-slate-700 transition-colors hover:border-brand-700 hover:bg-brand-50 hover:text-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:justify-start sm:text-sm"
                        >
                            <span>{{ $statusLabel }}</span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="rounded bg-slate-200/70 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-800">
                                    {{ $statusCounts[$statusKey] }}
                                </span>
                                @if (($overdueByStatus[$statusKey] ?? 0) > 0)
                                    <span class="hidden text-xs font-semibold text-rose-700 sm:inline">
                                        {{ $overdueByStatus[$statusKey] }} terlambat
                                    </span>
                                @endif
                            </span>
                        </a>
                    @endforeach
                </nav>
            </div>

            @if ($queueTransactions->isEmpty())
                <div class="p-8 text-center sm:p-12">
                    <div class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
                        <x-lucide-check-circle-2 class="size-6" aria-hidden="true" />
                    </div>
                    <h3 class="mt-3 text-sm font-bold text-slate-900 sm:text-base">Belum Ada Antrean</h3>
                    <p class="mx-auto mt-1 max-w-sm text-xs text-slate-500 sm:text-sm">
                        Semua cucian sudah diserahkan. Input penerimaan baru lewat kasir POS.
                    </p>
                    <div class="mt-4">
                        <x-ui.button :href="route('staff.transactions.create')" size="sm">
                            <x-lucide-plus class="size-4" aria-hidden="true" />
                            <span>Buka Kasir POS Baru</span>
                        </x-ui.button>
                    </div>
                </div>
            @else
                {{-- Tabel Desktop (>=xl) --}}
                <div
                    tabindex="0"
                    role="region"
                    aria-labelledby="priority-queue-heading"
                    class="hidden overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 xl:block"
                >
                    <table class="w-full text-left text-sm">
                        <caption class="sr-only">Antrean prioritas pengerjaan cucian</caption>
                        <thead class="border-b border-slate-200/80 bg-slate-50/75 text-xs font-bold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th scope="col" class="py-3.5 pl-6 pr-3">Kode Nota</th>
                                <th scope="col" class="px-3 py-3.5">Pelanggan</th>
                                <th scope="col" class="px-3 py-3.5">Estimasi Selesai</th>
                                <th scope="col" class="px-3 py-3.5">Tahap</th>
                                <th scope="col" class="px-3 py-3.5">Pembayaran</th>
                                <th scope="col" class="px-3 py-3.5 text-right">Tagihan</th>
                                <th scope="col" class="py-3.5 pl-3 pr-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach ($queueTransactions as $trx)
                                <tr @class([
                                    'transition hover:bg-brand-50/30',
                                    'bg-rose-50/35' => $trx->queue_is_overdue,
                                ])>
                                    <td class="whitespace-nowrap py-3.5 pl-6 pr-3 font-semibold">
                                        <a
                                            href="{{ route('staff.transactions.show', $trx) }}"
                                            class="inline-flex items-center gap-1 rounded font-mono font-bold text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                        >
                                            <span>{{ $trx->transaction_code }}</span>
                                            <x-lucide-external-link class="size-3 text-slate-500" aria-hidden="true" />
                                        </a>
                                    </td>

                                    <td class="max-w-[200px] px-3 py-3.5">
                                        <p class="truncate font-semibold text-slate-900">{{ $trx->customer?->name ?? 'Pelanggan Umum' }}</p>
                                        <p class="text-xs tabular-nums text-slate-500">{{ $trx->customer?->phone ?? '-' }}</p>
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        @if ($trx->queue_is_overdue)
                                            <x-ui.badge tone="danger" size="xs" dot>
                                                Terlambat {{ $trx->queue_hours }}j
                                            </x-ui.badge>
                                        @elseif ($trx->status !== \App\Enums\TransactionStatus::Selesai && $trx->estimated_completed_at)
                                            <x-ui.badge tone="neutral" size="xs">
                                                Sisa {{ $trx->queue_hours }} jam
                                            </x-ui.badge>
                                        @endif
                                        @if ($trx->estimated_completed_at)
                                            <p class="mt-0.5 text-xs tabular-nums text-slate-500">
                                                {{ $trx->estimated_completed_at->format('d/m, H:i') }}
                                            </p>
                                        @else
                                            <span class="text-xs text-slate-500">-</span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        <x-ui.status-badge :status="$trx->status" size="sm" />
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        <x-ui.payment-badge :status="$trx->queue_payment_status" size="sm" />
                                    </td>

                                    <td class="whitespace-nowrap px-3 py-3.5 text-right font-mono font-bold tabular-nums text-slate-900">
                                        <x-ui.money :value="$trx->total_amount" />
                                    </td>

                                    <td class="whitespace-nowrap py-3.5 pl-3 pr-6 text-right">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <x-ui.button :href="route('staff.transactions.show', $trx)" variant="soft" size="xs">
                                                Detail
                                            </x-ui.button>
                                            <x-ui.button
                                                :href="route('staff.transactions.print', $trx)"
                                                variant="secondary"
                                                size="icon"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                title="Cetak Struk Thermal Kasir"
                                                aria-label="Cetak nota {{ $trx->transaction_code }}"
                                            >
                                                <x-lucide-printer class="size-3.5" aria-hidden="true" />
                                            </x-ui.button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Kartu Antrean Mobile & Tablet (<xl) --}}
                <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 sm:p-5 xl:hidden">
                    @foreach ($queueTransactions as $trx)
                        <div @class([
                            'flex flex-col justify-between gap-3 rounded-xl border p-4',
                            'border-rose-200 bg-rose-50/35' => $trx->queue_is_overdue,
                            'border-slate-200 bg-white' => ! $trx->queue_is_overdue,
                        ])>
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <a
                                        href="{{ route('staff.transactions.show', $trx) }}"
                                        class="inline-flex items-center gap-1 rounded font-mono text-sm font-bold tracking-tight text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                    >
                                        <span>{{ $trx->transaction_code }}</span>
                                    </a>
                                    <p class="mt-0.5 truncate text-sm font-semibold text-slate-900">
                                        {{ $trx->customer?->name ?? 'Pelanggan Umum' }}
                                    </p>
                                    <p class="text-xs tabular-nums text-slate-500">
                                        {{ $trx->customer?->phone ?? '-' }}
                                    </p>
                                </div>

                                <div class="shrink-0 text-right">
                                    <p class="font-mono text-sm font-bold tabular-nums text-slate-900">
                                        <x-ui.money :value="$trx->total_amount" />
                                    </p>
                                    <div class="mt-1">
                                        <x-ui.payment-badge :status="$trx->queue_payment_status" size="sm" />
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-slate-50/80 px-3 py-2 text-xs">
                                <x-ui.status-badge :status="$trx->status" size="sm" />

                                <div class="flex items-center gap-1.5">
                                    @if ($trx->queue_is_overdue)
                                        <span class="font-bold text-rose-700">Terlambat {{ $trx->queue_hours }}j</span>
                                    @elseif ($trx->status !== \App\Enums\TransactionStatus::Selesai && $trx->estimated_completed_at)
                                        <span class="font-medium text-slate-600">Sisa {{ $trx->queue_hours }} jam</span>
                                    @endif

                                    @if ($trx->estimated_completed_at)
                                        <span class="tabular-nums text-slate-500">{{ $trx->estimated_completed_at->format('d/m, H:i') }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-2.5">
                                <x-ui.button :href="route('staff.transactions.show', $trx)" variant="soft" size="sm" class="flex-1 sm:flex-initial">
                                    Detail
                                </x-ui.button>
                                <x-ui.button
                                    :href="route('staff.transactions.print', $trx)"
                                    variant="secondary"
                                    size="sm"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="Cetak nota {{ $trx->transaction_code }}"
                                >
                                    <x-lucide-printer class="size-3.5" aria-hidden="true" />
                                    <span>Cetak</span>
                                </x-ui.button>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($queueTransactions->hasPages())
                    <div class="border-t border-slate-100 bg-slate-50/50 px-4 py-3.5 sm:px-6">
                        {{ $queueTransactions->links() }}
                    </div>
                @endif
            @endif
        </section>

        {{-- Widget Ringkasan Kas, Layanan & Pelanggan Baru --}}
        <div class="grid grid-cols-1 items-stretch gap-6 sm:grid-cols-2 xl:grid-cols-3">
            {{-- Card Kas Hari Ini --}}
            <div class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                            <x-lucide-wallet class="size-4" aria-hidden="true" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900 sm:text-base">Kas Hari Ini</h2>
                            <p class="text-xs text-slate-500">Rekap uang masuk untuk tutup shift kasir.</p>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <p class="text-xs font-medium text-slate-500">Total uang masuk</p>
                    <p class="mt-1 text-2xl font-bold tracking-tight tabular-nums text-slate-900 sm:text-3xl">
                        <x-ui.money :value="$cashTotal" />
                    </p>
                </div>

                {{-- Rincian Metode Pembayaran --}}
                <div class="mt-4 space-y-2.5 border-t border-slate-100 pt-3">
                    @foreach ($cashBreakdown as $method)
                        <div class="flex items-center justify-between gap-2 text-xs sm:text-sm">
                            <span class="flex items-center gap-2 text-slate-600">
                                <span class="size-2 shrink-0 rounded-full {{ $method['bar_class'] }}" aria-hidden="true"></span>
                                <span>{{ $method['method'] }}</span>
                            </span>
                            <span class="flex items-baseline gap-2">
                                <span class="font-mono font-bold tabular-nums text-slate-900">
                                    <x-ui.money :value="$method['total']" />
                                </span>
                                <span class="w-12 text-right text-xs tabular-nums text-slate-500">
                                    {{ number_format($method['percentage'], 1, ',', '.') }}%
                                </span>
                            </span>
                        </div>
                    @endforeach

                    @if ($cashTotal <= 0)
                        <p class="text-xs text-slate-500">Belum ada pembayaran sah hari ini.</p>
                    @endif
                </div>

                {{-- Status Tagihan Hari Ini --}}
                <div class="mt-auto grid grid-cols-2 gap-2.5 border-t border-slate-100 pt-4">
                    <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/40 p-3">
                        <p class="text-xs font-semibold text-emerald-800">Nota Lunas</p>
                        <p class="mt-0.5 text-lg font-bold tabular-nums text-emerald-900">
                            {{ number_format($paidTodayCount, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-amber-200/80 bg-amber-50/40 p-3">
                        <p class="text-xs font-semibold text-amber-800">Belum Lunas</p>
                        <p class="mt-0.5 text-lg font-bold tabular-nums text-amber-900">
                            {{ number_format($unpaidTodayCount, 0, ',', '.') }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Card Master Layanan Aktif --}}
            <div class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <div class="mb-4 flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <x-lucide-tag class="size-4" aria-hidden="true" />
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-slate-900 sm:text-base">Katalog Layanan</h2>
                            <p class="text-xs text-slate-500">Tarif dan estimasi durasi cuci.</p>
                        </div>
                    </div>
                    <a
                        href="{{ route('staff.services.index') }}"
                        class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                    >
                        <span>Katalog</span>
                        <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
                    </a>
                </div>

                <div class="space-y-2.5">
                    @forelse ($activeServices as $service)
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/60 p-3 transition hover:border-slate-200 hover:bg-slate-50">
                            <div class="min-w-0">
                                <h3 class="truncate text-xs font-bold text-slate-900 sm:text-sm">{{ $service->name }}</h3>
                                <p class="text-xs text-slate-500">Estimasi {{ $service->estimated_duration }} Jam</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="font-mono text-xs font-bold tabular-nums text-brand-700 sm:text-sm">
                                    Rp {{ number_format($service->price, 0, ',', '.') }}
                                </p>
                                <span class="text-xs text-slate-500">/ {{ $service->unit_label ?? $service->unit ?? 'kg' }}</span>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-slate-500">Belum ada layanan aktif.</p>
                    @endforelse
                </div>

                <div class="mt-auto border-t border-slate-100 pt-4">
                    <x-ui.button :href="route('staff.transactions.create')" size="sm" class="w-full">
                        <x-lucide-plus class="size-4" aria-hidden="true" />
                        <span>Buka Kasir POS Baru</span>
                    </x-ui.button>
                </div>
            </div>

            {{-- Pelanggan Baru --}}
            <x-dashboard.new-customers :customers="$recentCustomers" prefix="staff" class="sm:col-span-2 xl:col-span-1" />
        </div>

        {{-- Feed Aktivitas Riwayat Perubahan Status --}}
        <x-dashboard.activity-feed :activities="$recentActivities" prefix="staff" />
    </div>
</x-layouts::app>
