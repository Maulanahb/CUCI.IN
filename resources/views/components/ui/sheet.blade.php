@props([
    'name' => null,
    'show' => null,
    'title' => null,
    'description' => null,
    'side' => 'right',
    'maxWidth' => 'xl',
    'closable' => true,
    'closeTitle' => 'Tutup panel',
    'footerShow' => null,
])

@php
    $maxWidthClass = match ($maxWidth) {
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
        'full' => 'sm:max-w-full',
        default => 'sm:max-w-xl',
    };

    $showCondition = $show ?? ($name ? "openSheet === '{$name}'" : 'open');
    $closeAction = $show
        ? "{$show} = false" . ($name ? "; openSheet = null" : '')
        : ($name ? "openSheet = null" : 'open = false');
@endphp

<div
    x-cloak
    x-show="{{ $showCondition }}"
    x-data="{
        syncScroll(isOpen) {
            this.$el.toggleAttribute('data-sheet-open', Boolean(isOpen));
            const page = document.body;
            if (isOpen) {
                if (!page.classList.contains('overflow-hidden')) {
                    page.setAttribute('data-sheet-lock', '');
                    page.classList.add('overflow-hidden');
                }
                this.$nextTick(() => {
                    const body = this.$el.querySelector('[data-sheet-body]');
                    if (body) body.scrollTop = 0;
                });
            } else if (page.hasAttribute('data-sheet-lock') && !page.querySelector('[data-sheet-open]')) {
                page.classList.remove('overflow-hidden');
                page.removeAttribute('data-sheet-lock');
            }
        },
        destroy() { this.syncScroll(false); }
    }"
    x-effect="syncScroll({{ $showCondition }})"
    @keydown.escape.window="@if($closable) {{ $closeAction }} @endif"
    class="fixed inset-0 z-50 overflow-hidden overscroll-contain"
    role="dialog"
    aria-modal="true"
    @if($name) aria-labelledby="{{ $name }}-title" @endif
>
    {{-- Backdrop with soft blur --}}
    <div
        x-show="{{ $showCondition }}"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @if($closable) @click="{{ $closeAction }}" @endif
        class="fixed inset-0 overflow-hidden overscroll-contain bg-slate-900/40 backdrop-blur-xs transition-opacity cursor-pointer"
        aria-hidden="true"
    ></div>

    {{-- Slide-over Panel Container --}}
    <div class="fixed inset-y-0 right-0 flex max-w-full pl-0 sm:pl-10 pointer-events-none">
        <div
            x-show="{{ $showCondition }}"
            x-transition:enter="transform transition ease-out duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="pointer-events-auto w-screen {{ $maxWidthClass }}"
        >
            <div {{ $attributes->class([
                'flex h-dvh max-h-dvh flex-col overflow-hidden bg-white shadow-lg border-l border-slate-200/90 text-left transition-all',
            ]) }}>
                {{-- Header --}}
                @if ($title || $closable || isset($header))
                    <div class="shrink-0 flex items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-4 py-3.5 backdrop-blur-xs sm:px-6 sm:py-4">
                        @if (isset($header))
                            {{ $header }}
                        @else
                            <div class="min-w-0">
                                <h2 @if($name) id="{{ $name }}-title" @endif class="text-base font-bold tracking-tight text-slate-900">
                                    {{ $title }}
                                </h2>
                                @if ($description)
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $description }}
                                    </p>
                                @endif
                            </div>
                        @endif

                        @if ($closable)
                            <button
                                type="button"
                                @click="{{ $closeAction }}"
                                class="inline-flex size-10 pointer-coarse:size-11 shrink-0 items-center justify-center rounded-xl text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
                                aria-label="{{ $closeTitle }}"
                                data-tooltip="{{ $closeTitle }}"
                            >
                                <x-lucide-x class="size-5" aria-hidden="true" />
                            </button>
                        @endif
                    </div>
                @endif

                {{-- Body Content --}}
                <div data-sheet-body class="flex-1 space-y-6 overflow-y-auto overscroll-contain px-4 py-4 sm:px-6 sm:py-5 @if(! isset($footer)) pb-[max(1.25rem,env(safe-area-inset-bottom))] @endif">
                    {{ $slot }}
                </div>

                {{-- Footer / Actions --}}
                @if (isset($footer))
                    <div
                        @if ($footerShow) x-show="{{ $footerShow }}" @endif
                        class="shrink-0 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/90 px-4 pt-3.5 pb-[max(0.875rem,env(safe-area-inset-bottom))] backdrop-blur-xs sm:px-6"
                    >
                        {{ $footer }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
