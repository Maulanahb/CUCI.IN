@php
    $loginCanonical = rtrim((string) config('app.canonical_url', 'https://portal-cuciin.web.id'), '/').'/login';
@endphp
<x-layouts::guest
    title="Masuk"
    description="Masuk ke akun CUCI.IN untuk memantau status cucian secara real-time, melihat riwayat nota, atau mengelola transaksi laundry."
    :canonical="$loginCanonical"
>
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
                Masuk ke CUCI.IN
            </h1>
            <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                Pantau status cucian, riwayat nota, atau kelola transaksi laundry Anda.
            </p>
        </div>

        {{-- Status Notification --}}
        @if (session('status'))
            <x-ui.alert variant="success" class="mt-5 shadow-2xs">
                {{ session('status') }}
            </x-ui.alert>
        @endif

        {{-- Form Login --}}
        <form
            method="POST"
            action="{{ route('login.store') }}"
            class="mt-6 space-y-4"
            x-data="{ submitting: false }"
            @submit="submitting = true"
            novalidate
        >
            @csrf

            {{-- Input Email --}}
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700">Email</label>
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
                        enterkeyhint="next"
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

            {{-- Input Password dengan Toggle Show/Hide Alpine.js --}}
            <div x-data="{ show: false }">
                <label for="password" class="block text-xs font-semibold text-slate-700">Password</label>
                <div class="relative mt-1.5">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                        <x-lucide-lock class="size-4" aria-hidden="true" />
                    </div>
                    <input
                        id="password"
                        name="password"
                        :type="show ? 'text' : 'password'"
                        required
                        autocomplete="current-password"
                        enterkeyhint="done"
                        @error('password') aria-describedby="password-error" aria-invalid="true" @enderror
                        placeholder="Masukkan kata sandi akun"
                        @class([
                            'min-h-11 w-full rounded-xl border py-2.5 pl-10 pr-11 text-base text-slate-900 placeholder-slate-400 transition focus:outline-none focus:ring-2 sm:text-sm',
                            'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('password'),
                            'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('password'),
                        ])
                    />
                    <button
                        type="button"
                        @click="show = !show"
                        class="absolute inset-y-0 right-0 flex min-w-11 items-center justify-center rounded-r-xl px-3.5 text-slate-500 transition hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 cursor-pointer"
                        :aria-pressed="show ? 'true' : 'false'"
                        :aria-label="show ? 'Sembunyikan password' : 'Lihat password'"
                    >
                        <x-lucide-eye x-show="!show" class="size-4" aria-hidden="true" />
                        <x-lucide-eye-off x-cloak x-show="show" class="size-4" aria-hidden="true" />
                    </button>
                </div>
                @error('password')
                    <p id="password-error" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
                        <x-lucide-alert-circle class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            {{-- Link Lupa Password & Remember Me --}}
            <div class="flex items-center justify-between pt-1 text-xs">
                <label class="inline-flex cursor-pointer select-none items-center gap-2 py-1 text-slate-600">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        @checked(old('remember'))
                        class="size-4 rounded border-slate-300 text-brand-600 focus:ring-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                    />
                    <span>Ingat saya</span>
                </label>

                <a
                    href="{{ route('password.request') }}"
                    class="rounded py-1 font-medium text-brand-700 transition hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                >
                    Lupa Password?
                </a>
            </div>

            {{-- Proteksi Anti-Bot Cloudflare Turnstile --}}
            <x-ui.turnstile action="login" />

            {{-- Tombol Submit --}}
            <button
                type="submit"
                id="login-submit-button"
                :disabled="submitting"
                class="mt-2 flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 py-2.5 text-center text-sm font-semibold text-white shadow-xs transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:cursor-not-allowed disabled:opacity-70 cursor-pointer"
            >
                <x-lucide-log-in class="size-4" aria-hidden="true" />
                <span>Masuk</span>
            </button>
        </form>

        {{-- Pemisah & Opsi Login Google Khusus Customer --}}
        <div class="relative my-5 flex items-center">
            <div class="grow border-t border-slate-200"></div>
            <span class="mx-3 shrink-0 text-xs font-medium text-slate-500">atau masuk cepat</span>
            <div class="grow border-t border-slate-200"></div>
        </div>

        <a
            id="btn-google-login"
            href="{{ route('auth.google.redirect') }}"
            class="flex min-h-11 w-full items-center justify-center gap-2.5 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z" />
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z" />
                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z" />
                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z" />
            </svg>
            <span>Masuk dengan Google</span>
        </a>
    </div>

    {{-- Link Registrasi & Lacak Nota Bawah Card --}}
    <div class="mt-6 space-y-2 text-center text-xs">
        <p class="text-slate-600">
            Belum memiliki akun?
            <a
                href="{{ route('register') }}"
                class="rounded font-semibold text-brand-700 transition hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
                Daftar Pelanggan
            </a>
        </p>

        <p class="text-slate-500">
            Ingin lacak pesanan tanpa login?
            <a
                href="{{ route('transactions.lookup') }}"
                class="rounded font-semibold text-brand-700 transition hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
                Cek Transaksi
            </a>
        </p>
    </div>
</x-layouts::guest>
