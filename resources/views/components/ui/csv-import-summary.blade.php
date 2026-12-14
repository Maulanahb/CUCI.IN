@php
    $result = session('import_result');
@endphp

@if (is_array($result))
    @php
        $imported = (int) ($result['imported'] ?? 0);
        $skipped = (int) ($result['skipped'] ?? 0);
        $failed = (int) ($result['failed'] ?? 0);
        $errorsList = is_array($result['errors'] ?? null) ? $result['errors'] : [];
        $totalErrors = (int) ($result['total_errors'] ?? count($errorsList));
        $tone = $failed > 0 && $imported === 0 ? 'danger' : ($failed > 0 || $skipped > 0 ? 'warning' : 'success');
    @endphp

    <div
        x-data="{ open: true }"
        x-show="open"
        role="status"
        @class([
            'rounded-2xl border p-4 sm:p-5',
            'border-emerald-200 bg-emerald-50/70 text-emerald-950' => $tone === 'success',
            'border-amber-200 bg-amber-50/70 text-amber-950' => $tone === 'warning',
            'border-rose-200 bg-rose-50/70 text-rose-950' => $tone === 'danger',
        ])
    >
        <div class="flex items-start justify-between gap-3">
            <div class="space-y-2 min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    @if ($tone === 'success')
                        <x-lucide-check-circle-2 class="size-4 shrink-0 text-emerald-700" aria-hidden="true" />
                    @elseif ($tone === 'warning')
                        <x-lucide-alert-triangle class="size-4 shrink-0 text-amber-700" aria-hidden="true" />
                    @else
                        <x-lucide-x-circle class="size-4 shrink-0 text-rose-700" aria-hidden="true" />
                    @endif
                    <p class="text-sm font-bold">{{ $result['message'] ?? 'Hasil impor CSV.' }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="inline-flex items-center rounded-lg bg-white/90 px-2.5 py-1 font-mono font-semibold tabular-nums text-emerald-800 ring-1 ring-emerald-200/80">
                        Tersimpan: {{ number_format($imported, 0, ',', '.') }}
                    </span>
                    <span class="inline-flex items-center rounded-lg bg-white/90 px-2.5 py-1 font-mono font-semibold tabular-nums text-slate-700 ring-1 ring-slate-200/80">
                        Duplikat dilewati: {{ number_format($skipped, 0, ',', '.') }}
                    </span>
                    <span class="inline-flex items-center rounded-lg bg-white/90 px-2.5 py-1 font-mono font-semibold tabular-nums text-rose-800 ring-1 ring-rose-200/80">
                        Gagal validasi: {{ number_format($failed, 0, ',', '.') }}
                    </span>
                </div>

                @if ($errorsList !== [])
                    <div class="mt-2 rounded-xl border border-slate-200/80 bg-white/90 p-3">
                        <p class="mb-1.5 text-xs font-semibold text-slate-700">
                            Rincian baris bermasalah
                            @if ($totalErrors > count($errorsList))
                                (menampilkan {{ count($errorsList) }} dari {{ number_format($totalErrors, 0, ',', '.') }} kesalahan):
                            @else
                                ({{ count($errorsList) }}):
                            @endif
                        </p>
                        <ul class="max-h-48 list-disc space-y-1 overflow-y-auto pl-4 text-xs text-slate-700">
                            @foreach ($errorsList as $item)
                                <li>
                                    <span class="font-mono font-semibold text-slate-900">Baris {{ (int) ($item['row'] ?? 0) }}</span>
                                    @if (! empty($item['field']))
                                        <span class="text-slate-500">({{ $item['field'] }})</span>
                                    @endif
                                    : {{ $item['message'] ?? '' }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <button
                type="button"
                @click="open = false"
                aria-label="Tutup ringkasan impor"
                class="flex min-h-9 min-w-9 pointer-coarse:min-h-11 pointer-coarse:min-w-11 shrink-0 cursor-pointer items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-white/80 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
                <x-lucide-x class="size-4" aria-hidden="true" />
            </button>
        </div>
    </div>
@endif
