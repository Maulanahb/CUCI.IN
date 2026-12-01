@props([
    'customers',
    'prefix' => null,
])

@php
    $prefix = $prefix ?? (request()->routeIs('admin.*') ? 'admin' : 'staff');
@endphp

<div {{ $attributes->class(['flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 sm:p-6']) }}>
    <div class="mb-4 flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
        <div class="flex items-center gap-2">
            <div class="flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                <x-lucide-user-plus class="size-4" aria-hidden="true" />
            </div>
            <div>
                <h2 class="text-sm font-bold text-slate-900 sm:text-base">Pelanggan Baru</h2>
                <p class="text-xs text-slate-500">
                    @if ($customers->isEmpty())
                        Pendaftar terbaru.
                    @elseif (method_exists($customers, 'total'))
                        {{ $customers->total() }} pelanggan terdaftar, 5 per halaman.
                    @else
                        {{ $customers->count() }} pendaftar terbaru.
                    @endif
                </p>
            </div>
        </div>
        <a
            href="{{ route("{$prefix}.customers.index") }}"
            class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
            <span>Semua</span>
            <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
        </a>
    </div>

    @if ($customers->isEmpty())
        <div class="flex flex-1 flex-col items-center justify-center py-8 text-center">
            <div class="flex size-11 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                <x-lucide-users class="size-5" aria-hidden="true" />
            </div>
            <p class="mt-3 text-xs font-semibold text-slate-700">Belum Ada Pelanggan</p>
            <p class="mt-1 max-w-xs text-xs text-slate-500">Data customer laundry baru akan ditampilkan di sini.</p>
        </div>
    @else
        <ul class="divide-y divide-slate-100">
            @foreach ($customers as $customer)
                @php
                    $initials = collect(preg_split('/\s+/u', trim((string) $customer->name)))
                        ->filter()
                        ->take(2)
                        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp

                <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-xs font-bold text-emerald-700 ring-1 ring-emerald-600/15">
                        {{ $initials !== '' ? $initials : '?' }}
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="min-w-0 truncate text-sm font-semibold text-slate-900">{{ $customer->name }}</p>

                            @if ($customer->transactions_count > 0)
                                <x-ui.badge tone="neutral" size="sm" class="shrink-0">
                                    {{ $customer->transactions_count }} transaksi
                                </x-ui.badge>
                            @else
                                <x-ui.badge tone="warning" size="sm" class="shrink-0" title="Pelanggan belum memiliki transaksi">
                                    0 transaksi
                                </x-ui.badge>
                            @endif
                        </div>

                        <p class="mt-0.5 min-w-0 truncate text-xs text-slate-500">
                            <span class="font-medium tabular-nums text-slate-600">{{ $customer->phone ?? 'Tanpa nomor HP' }}</span>
                            <span class="mx-1 text-slate-500" aria-hidden="true">&bull;</span>
                            <span class="text-slate-500">Terdaftar {{ $customer->created_at?->locale('id')->diffForHumans() ?? '-' }}</span>
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>

        @if (method_exists($customers, 'hasPages') && $customers->hasPages())
            <div class="mt-auto border-t border-slate-100 pt-3">
                {{ $customers->onEachSide(1)->links() }}
            </div>
        @endif
    @endif
</div>
