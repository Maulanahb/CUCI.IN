<x-layouts::guest title="Lupa Password">
    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
        {{-- Header & Logo Brand --}}
        <div class="flex flex-col items-center text-center">
            <a
                href="{{ route('home') }}"
                class="inline-flex items-center gap-2.5 rounded-lg transition hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600"
            >
                <x-app-logo class="size-10 drop-shadow-xs" />
                <span class="text-xl font-bold tracking-tight text-slate-900">CUCI<span class="text-brand-600">.IN</span></span>
            </a>

            <h1 class="mt-5 text-xl font-bold tracking-tight text-slate-900">
                Lupa Kata Sandi?
            </h1>
            <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                Masukkan email akun yang terdaftar. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi Anda.
            </p>
        </div>

        {{-- Status Notification --}}
        @if (session('status'))
            <x-ui.alert variant="success" class="mt-5 shadow-2xs">
                {{ session('status') }}
            </x-ui.alert>
        @endif

        {{-- Form Permintaan Link Reset --}}
        <form
            method="POST"
            action="{{ route('password.email') }}"
            class="mt-6 space-y-4"
            x-data="{ submitting: false }"
            @submit="submitting = true"
            novalidate
        >
            @csrf

            {{-- Input Email --}}
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700">Email Terdaftar</label>
                <div class="relative mt-1.5">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                        <x-lucide-mail class="size-4" aria-hidden="true" />
                    </div>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        inputmode="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        spellcheck="false"
                        enterkeyhint="done"
                        @error('email') aria-describedby="email-error" aria-invalid="true" @enderror
                        placeholder="nama@email.com"
                        @class([
                            'min-h-11 w-full rounded-xl border py-2.5 pl-10 pr-4 text-base text-slate-900 placeholder-slate-400 transition focus:outline-none focus:ring-2 sm:text-sm',
                            'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('email'),
                            'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('email'),
                        ])
                    />
                </div>
                @error('email')
                    <p id="email-error" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
                        <x-lucide-alert-circle class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            {{-- Proteksi Anti-Bot Cloudflare Turnstile --}}
            <x-ui.turnstile action="forgot-password" />

            {{-- Tombol Submit --}}
            <button
                type="submit"
                :disabled="submitting"
                class="mt-2 flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 py-2.5 text-center text-sm font-semibold text-white shadow-xs transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:cursor-not-allowed disabled:opacity-70 cursor-pointer"
            >
                <x-lucide-send class="size-4" aria-hidden="true" />
                <span>Kirim Tautan Reset Password</span>
            </button>
        </form>
    </div>

    {{-- Link Kembali ke Login --}}
    <div class="mt-6 text-center text-xs text-slate-600">
        Ingat kata sandi Anda?
        <a
            href="{{ route('login') }}"
            class="rounded font-semibold text-brand-700 transition hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
            Kembali ke Halaman Masuk
        </a>
    </div>
</x-layouts::guest>
