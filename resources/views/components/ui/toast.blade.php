@php
    $flashMap = [
        ['key' => 'success', 'type' => 'success', 'title' => null],
        ['key' => 'status', 'type' => 'success', 'title' => null],
        ['key' => 'payment_proof_success', 'type' => 'success', 'title' => 'Bukti Pembayaran Terkirim!'],
        ['key' => 'info', 'type' => 'info', 'title' => null],
        ['key' => 'warning', 'type' => 'warning', 'title' => null],
        ['key' => 'error', 'type' => 'error', 'title' => null],
    ];

    $initialToasts = [];
    $seen = [];

    foreach ($flashMap as $entry) {
        $value = session($entry['key']);
        if (! is_string($value) || trim($value) === '') {
            continue;
        }
        $signature = $entry['type'].'|'.trim($value);
        if (isset($seen[$signature])) {
            continue;
        }
        $seen[$signature] = true;
        $initialToasts[] = [
            'type' => $entry['type'],
            'title' => $entry['title'],
            'message' => trim($value),
        ];
    }
@endphp

<div
    id="cuciin-toast-stack"
    x-data="{
        toasts: [],
        nextId: 1,
        add(detail) {
            const type = ['success', 'info', 'warning', 'error'].includes(detail?.type) ? detail.type : 'info';
            const message = String(detail?.message ?? '').trim();
            if (!message) return;
            const id = this.nextId++;
            const duration = type === 'error' ? 0 : (type === 'warning' ? 6000 : 4000);
            const item = { id, type, message, paused: false, timer: null, duration };
            this.toasts.push(item);
            if (this.toasts.length > 3) {
                const removed = this.toasts.shift();
                if (removed?.timer) clearTimeout(removed.timer);
            }
            if (duration > 0) {
                item.timer = setTimeout(() => this.remove(id), duration);
            }
        },
        remove(id) {
            const idx = this.toasts.findIndex((t) => t.id === id);
            if (idx === -1) return;
            if (this.toasts[idx].timer) clearTimeout(this.toasts[idx].timer);
            this.toasts.splice(idx, 1);
        },
        pause(item) {
            if (item.timer) {
                clearTimeout(item.timer);
                item.timer = null;
            }
            item.paused = true;
        },
        resume(item) {
            item.paused = false;
            if (item.duration > 0) {
                item.timer = setTimeout(() => this.remove(item.id), item.duration);
            }
        }
    }"
    @toast.window="add($event.detail)"
    class="pointer-events-none fixed inset-x-4 top-4 z-[65] flex flex-col items-end gap-2.5 sm:inset-x-auto sm:right-4 sm:w-full sm:max-w-sm print:hidden"
>
    {{-- Server-rendered flash toasts (terbaca langsung di HTML/PHPUnit & auto-dismiss) --}}
    @foreach ($initialToasts as $toast)
        @php
            $durationMs = $toast['type'] === 'error' ? 0 : ($toast['type'] === 'warning' ? 6000 : 4000);
            $cardClasses = match ($toast['type']) {
                'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
                'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
                'error' => 'border-rose-200 bg-rose-50 text-rose-900',
                default => 'border-brand-200 bg-brand-50 text-brand-900',
            };
        @endphp
        <div
            x-data="{
                open: true,
                timer: null,
                duration: {{ $durationMs }},
                start() {
                    if (this.duration > 0) {
                        this.timer = setTimeout(() => this.open = false, this.duration);
                    }
                },
                pause() {
                    if (this.timer) { clearTimeout(this.timer); this.timer = null; }
                }
            }"
            x-init="start()"
            x-show="open"
            @mouseenter="pause()"
            @mouseleave="start()"
            @focusin="pause()"
            @focusout="start()"
            role="{{ $toast['type'] === 'error' ? 'alert' : 'status' }}"
            aria-live="{{ $toast['type'] === 'error' ? 'assertive' : 'polite' }}"
            class="pointer-events-auto flex w-full items-start gap-2.5 rounded-xl border px-3.5 py-3 text-sm shadow-2xs {{ $cardClasses }}"
        >
            @if ($toast['type'] === 'success')
                <x-lucide-check-circle-2 class="mt-0.5 size-4 shrink-0 text-emerald-600" aria-hidden="true" />
            @elseif ($toast['type'] === 'warning')
                <x-lucide-alert-triangle class="mt-0.5 size-4 shrink-0 text-amber-600" aria-hidden="true" />
            @elseif ($toast['type'] === 'error')
                <x-lucide-alert-circle class="mt-0.5 size-4 shrink-0 text-rose-600" aria-hidden="true" />
            @else
                <x-lucide-info class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" />
            @endif

            <div class="min-w-0 flex-1">
                @if (! empty($toast['title']))
                    <p class="text-xs font-bold leading-snug sm:text-sm">{{ $toast['title'] }}</p>
                @endif
                <p class="text-xs font-medium leading-relaxed sm:text-sm">{{ $toast['message'] }}</p>
            </div>

            <button
                type="button"
                @click="open = false"
                aria-label="Tutup notifikasi"
                class="-mr-1 -mt-1 inline-flex size-8 pointer-coarse:size-11 shrink-0 cursor-pointer items-center justify-center rounded-lg text-current/70 transition-colors hover:bg-black/5 hover:text-current focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
                <x-lucide-x class="size-4" aria-hidden="true" />
            </button>
        </div>
    @endforeach

    {{-- Dynamic Alpine toasts via $dispatch('toast', { type, message }) --}}
    <template x-for="item in toasts" :key="item.id">
        <div
            @mouseenter="pause(item)"
            @mouseleave="resume(item)"
            @focusin="pause(item)"
            @focusout="resume(item)"
            :role="item.type === 'error' ? 'alert' : 'status'"
            :aria-live="item.type === 'error' ? 'assertive' : 'polite'"
            :class="{
                'border-emerald-200 bg-emerald-50 text-emerald-900': item.type === 'success',
                'border-amber-200 bg-amber-50 text-amber-900': item.type === 'warning',
                'border-rose-200 bg-rose-50 text-rose-900': item.type === 'error',
                'border-brand-200 bg-brand-50 text-brand-900': item.type === 'info',
            }"
            class="pointer-events-auto flex w-full items-start gap-2.5 rounded-xl border px-3.5 py-3 text-sm shadow-2xs"
        >
            <x-lucide-check-circle-2 x-show="item.type === 'success'" class="mt-0.5 size-4 shrink-0 text-emerald-600" aria-hidden="true" />
            <x-lucide-alert-triangle x-show="item.type === 'warning'" class="mt-0.5 size-4 shrink-0 text-amber-600" aria-hidden="true" />
            <x-lucide-alert-circle x-show="item.type === 'error'" class="mt-0.5 size-4 shrink-0 text-rose-600" aria-hidden="true" />
            <x-lucide-info x-show="item.type === 'info'" class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" />

            <p class="min-w-0 flex-1 text-xs font-medium leading-relaxed sm:text-sm" x-text="item.message"></p>

            <button
                type="button"
                @click="remove(item.id)"
                aria-label="Tutup notifikasi"
                class="-mr-1 -mt-1 inline-flex size-8 pointer-coarse:size-11 shrink-0 cursor-pointer items-center justify-center rounded-lg text-current/70 transition-colors hover:bg-black/5 hover:text-current focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
                <x-lucide-x class="size-4" aria-hidden="true" />
            </button>
        </div>
    </template>
</div>
