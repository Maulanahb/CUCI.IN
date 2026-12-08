<x-layouts::guest title="Atur Ulang Password">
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
                Atur Ulang Kata Sandi
            </h1>
            <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                Buat kata sandi baru minimal 8 karakter untuk mengamankan kembali akun Anda.
            </p>
        </div>

        {{-- Form Reset Password --}}
        <form
            method="POST"
            action="{{ route('password.update') }}"
            class="mt-6 space-y-4"
            x-data="{ submitting: false }"
            @submit="submitting = true"
            novalidate
        >
            @csrf

            {{-- Token Rahasia --}}
            <input type="hidden" name="token" value="{{ $token }}" />

            {{-- Input Email --}}
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700">Email Akun</label>
                <div class="relative mt-1.5">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                        <x-lucide-mail class="size-4" aria-hidden="true" />
                    </div>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        inputmode="email"
                        value="{{ old('email', $email) }}"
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

            {{-- Input Password Baru --}}
            <div x-data="{ show: false }">
                <label for="password" class="block text-xs font-semibold text-slate-700">Password Baru</label>
                <div class="relative mt-1.5">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                        <x-lucide-lock class="size-4" aria-hidden="true" />
                    </div>
                    <input
                        id="password"
                        name="password"
                        :type="show ? 'text' : 'password'"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        enterkeyhint="next"
                        aria-describedby="password-help @error('password') password-error @enderror"
                        @error('password') aria-invalid="true" @enderror
                        placeholder="Minimal 8 karakter"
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
                <p id="password-help" class="mt-1.5 text-xs text-slate-500">
                    Minimal 8 karakter.
                </p>
                @error('password')
                    <p id="password-error" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
                        <x-lucide-alert-circle class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            {{-- Input Konfirmasi Password --}}
            <div x-data="{ show: false }">
                <label for="password_confirmation" class="block text-xs font-semibold text-slate-700">Ulangi Password Baru</label>
                <div class="relative mt-1.5">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                        <x-lucide-shield-check class="size-4" aria-hidden="true" />
                    </div>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        :type="show ? 'text' : 'password'"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        enterkeyhint="done"
                        @error('password_confirmation') aria-describedby="password-confirmation-error" aria-invalid="true" @enderror
                        placeholder="Ulangi password baru"
                        @class([
                            'min-h-11 w-full rounded-xl border py-2.5 pl-10 pr-11 text-base text-slate-900 placeholder-slate-400 transition focus:outline-none focus:ring-2 sm:text-sm',
                            'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('password_confirmation'),
                            'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('password_confirmation'),
                        ])
                    />
                    <button
                        type="button"
                        @click="show = !show"
                        class="absolute inset-y-0 right-0 flex min-w-11 items-center justify-center rounded-r-xl px-3.5 text-slate-500 transition hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 cursor-pointer"
                        :aria-pressed="show ? 'true' : 'false'"
                        :aria-label="show ? 'Sembunyikan konfirmasi password' : 'Lihat konfirmasi password'"
                    >
                        <x-lucide-eye x-show="!show" class="size-4" aria-hidden="true" />
                        <x-lucide-eye-off x-cloak x-show="show" class="size-4" aria-hidden="true" />
                    </button>
                </div>
                @error('password_confirmation')
                    <p id="password-confirmation-error" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
                        <x-lucide-alert-circle class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            {{-- Tombol Submit --}}
            <button
                type="submit"
                id="reset-password-submit-button"
                :disabled="submitting"
                class="mt-2 flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 py-2.5 text-center text-sm font-semibold text-white shadow-xs transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:cursor-not-allowed disabled:opacity-70 cursor-pointer"
            >
                <x-lucide-check class="size-4" aria-hidden="true" />
                <span>Simpan Kata Sandi Baru</span>
            </button>
        </form>
    </div>

    {{-- Link Bawah Card --}}
    <div class="mt-6 text-center text-xs text-slate-600">
        Batal atur ulang sandi?
        <a
            href="{{ route('login') }}"
            class="rounded font-semibold text-brand-700 transition hover:text-brand-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
        >
            Kembali ke Halaman Masuk
        </a>
    </div>
</x-layouts::guest>
