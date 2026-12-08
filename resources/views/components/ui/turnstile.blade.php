@props([
    'action' => 'auth',
])

@php
    $turnstileEnabled = app(\App\Services\TurnstileVerifier::class)->isEnabled();
@endphp

@if ($turnstileEnabled)
    @once
        @push('head')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endpush
    @endonce

    <div class="pt-1">
        <div
            class="cf-turnstile"
            data-sitekey="{{ config('services.turnstile.site_key') }}"
            data-action="{{ $action }}"
            data-theme="light"
            data-language="id"
            data-size="flexible"
        ></div>

        @error('cf-turnstile-response')
            <p role="alert" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
                <x-lucide-alert-circle class="size-3.5 shrink-0" aria-hidden="true" />
                <span>{{ $message }}</span>
            </p>
        @enderror
    </div>
@endif
