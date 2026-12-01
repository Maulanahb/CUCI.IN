@props([
    'activities',
    'prefix' => null,
])

@php
    $prefix = $prefix ?? (request()->routeIs('admin.*') ? 'admin' : 'staff');
    $transactionsRoute = "{$prefix}.transactions.index";
@endphp

<div {{ $attributes->class(['flex min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 sm:p-6']) }}>
    <div class="mb-4 flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
        <div class="flex items-center gap-2">
            <div class="flex size-8 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                <x-lucide-history class="size-4" aria-hidden="true" />
            </div>
            <div>
                <div class="flex items-center gap-1.5">
                    <h2 class="text-sm font-bold text-slate-900 sm:text-base">Aktivitas Cucian</h2>
                    @if ($activities->isNotEmpty())
                        <span class="inline-flex items-center rounded-full bg-brand-50 px-2 py-0.5 text-xs font-bold tabular-nums text-brand-700">
                            {{ method_exists($activities, 'total') ? $activities->total() : $activities->count() }}
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500">
                    {{ method_exists($activities, 'total') ? 'Pembaruan status terbaru oleh tim, 5 per halaman.' : 'Pembaruan status terbaru oleh tim.' }}
                </p>
            </div>
        </div>
        <a
            href="{{ route($transactionsRoute) }}"
            class="inline-flex min-h-9 pointer-coarse:min-h-11 shrink-0 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-brand-700 hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
            <span>Transaksi</span>
            <x-lucide-arrow-right class="size-3.5" aria-hidden="true" />
        </a>
    </div>

    @if ($activities->isEmpty())
        <div class="flex flex-1 flex-col items-center justify-center py-8 text-center">
            <div class="flex size-11 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                <x-lucide-clock class="size-5" aria-hidden="true" />
            </div>
            <p class="mt-3 text-xs font-semibold text-slate-700">Belum Ada Aktivitas Status</p>
            <p class="mt-1 max-w-xs text-xs text-slate-500">Pembaruan pengerjaan cucian oleh staf akan tercatat di sini.</p>
        </div>
    @else
        <ul class="divide-y divide-slate-100">
            @foreach ($activities as $activity)
                @php
                    $actor = $activity->changedBy?->name;
                    $initials = collect(preg_split('/\s+/u', trim((string) $actor)))
                        ->filter()
                        ->take(2)
                        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                    $transaction = $activity->transaction;
                @endphp

                <li class="flex gap-3 py-3 first:pt-0 last:pb-0">
                    <div class="flex size-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-700">
                        @if ($actor)
                            <span class="text-xs font-bold">{{ $initials }}</span>
                        @else
                            <x-lucide-bot class="size-4 text-slate-500" aria-hidden="true" />
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <p class="min-w-0 text-xs text-slate-600">
                                <span class="font-bold text-slate-900">{{ $actor ?? 'Sistem' }}</span>
                                <span>mengubah status</span>
                            </p>
                            <time
                                class="shrink-0 text-xs text-slate-500"
                                datetime="{{ $activity->changed_at?->toIso8601String() }}"
                                title="{{ $activity->changed_at?->locale('id')->translatedFormat('d F Y, H:i') }}"
                            >
                                {{ $activity->changed_at?->locale('id')->diffForHumans() ?? '-' }}
                            </time>
                        </div>

                        <p class="mt-0.5 flex min-w-0 flex-wrap items-center gap-1 text-xs text-slate-500">
                            @if ($transaction)
                                <a
                                    href="{{ route("{$prefix}.transactions.show", $transaction) }}"
                                    class="rounded font-mono font-bold text-brand-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                                >
                                    {{ $transaction->transaction_code }}
                                </a>
                            @else
                                <span class="font-mono font-bold text-slate-700">-</span>
                            @endif

                            @if ($transaction?->customer?->name)
                                <span class="text-slate-500" aria-hidden="true">&bull;</span>
                                <span class="truncate">{{ $transaction->customer->name }}</span>
                            @endif
                        </p>

                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                            @if ($activity->previous_status)
                                <x-ui.status-badge :status="$activity->previous_status" size="sm" />
                                <x-lucide-arrow-right class="size-3 text-slate-500" aria-hidden="true" />
                            @else
                                <span class="text-xs font-medium text-slate-500">Status awal</span>
                            @endif

                            <x-ui.status-badge :status="$activity->status" size="sm" />
                        </div>

                        @if ($activity->notes)
                            <p class="mt-1 line-clamp-2 text-xs italic text-slate-500" title="{{ $activity->notes }}">
                                "{{ $activity->notes }}"
                            </p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        @if (method_exists($activities, 'hasPages') && $activities->hasPages())
            <div class="mt-auto border-t border-slate-100 pt-3">
                {{ $activities->onEachSide(1)->links() }}
            </div>
        @endif
    @endif
</div>
