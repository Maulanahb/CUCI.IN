@props([
    'steps' => ['Diterima', 'Diproses', 'Selesai', 'Diambil'],
    'current' => 1,
    'isCanceled' => false,
])

@php
    $totalSteps = count($steps);
    $progressPercent = $totalSteps > 1
        ? max(0, min(100, (($current - 1) / ($totalSteps - 1)) * 100))
        : 0;
@endphp

@if (! $isCanceled)
    <div {{ $attributes->class(['w-full py-2']) }}>
        <div class="relative">
            {{-- Connecting Progress Line --}}
            <div class="absolute left-[12.5%] right-[12.5%] top-4 z-0 h-1 rounded-full bg-slate-200" aria-hidden="true">
                <div
                    class="h-full rounded-full bg-brand-700 transition-all duration-500 ease-out"
                    style="width: {{ $progressPercent }}%;"
                ></div>
            </div>

            {{-- Steps List --}}
            <ol class="relative z-10 grid" style="grid-template-columns: repeat({{ $totalSteps }}, minmax(0, 1fr));">
                @foreach ($steps as $index => $step)
                    @php
                        $stepNumber = $index + 1;
                        $isCompleted = $stepNumber < $current;
                        $isCurrent = $stepNumber === (int) $current;
                        $isUpcoming = $stepNumber > $current;
                    @endphp

                    <li class="flex flex-col items-center px-1 text-center" @if ($isCurrent) aria-current="step" @endif>
                        {{-- Step Circle Indicator --}}
                        <div
                            @class([
                                'flex size-8 items-center justify-center rounded-full text-xs font-bold transition-colors duration-300 sm:size-9 sm:text-sm',
                                'bg-brand-700 text-white' => $isCompleted,
                                'bg-brand-700 font-extrabold text-white ring-4 ring-brand-100/90' => $isCurrent,
                                'border-2 border-slate-200 bg-white text-slate-500' => $isUpcoming,
                            ])
                        >
                            @if ($isCompleted)
                                <x-lucide-check class="size-4 stroke-[2.5]" aria-hidden="true" />
                            @else
                                <span>{{ $stepNumber }}</span>
                            @endif
                        </div>

                        {{-- Step Label --}}
                        <span
                            @class([
                                'mt-2 text-center text-xs leading-tight transition-colors',
                                'font-extrabold text-brand-900' => $isCurrent,
                                'font-bold text-slate-800' => $isCompleted,
                                'font-medium text-slate-500' => $isUpcoming,
                            ])
                        >
                            {{ $step === 'Diproses' ? 'Sedang Diproses' : $step }}
                        </span>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
@else
    <div {{ $attributes->class(['flex w-full items-center justify-center gap-2 rounded-xl border border-rose-200/80 bg-rose-50 p-3.5 text-center text-xs font-semibold text-rose-700']) }}>
        <x-lucide-alert-circle class="size-4 shrink-0 text-rose-600" aria-hidden="true" />
        <span>Pesanan cucian ini telah berstatus dibatalkan.</span>
    </div>
@endif
