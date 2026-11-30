<x-layouts::guest title="Daftar Akun Pelanggan" maxWidth="max-w-lg">
    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:p-8">
        {{-- Header & Logo Brand --}}
        <div class="flex flex-col items-center text-center">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 transition hover:opacity-90">
                <x-app-logo class="size-10 drop-shadow-xs" />
                <span class="text-xl font-bold tracking-tight text-brand-700">CUCI<span class="text-brand-500">.IN</span></span>
            </a>

            <p class="mt-2 text-xs font-medium text-slate-500">
                Sistem Manajemen Operasional Laundry
            </p>

            <h1 class="mt-5 text-xl font-bold tracking-tight text-slate-900">
                Daftar Akun Pelanggan
            </h1>
            <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                Pantau progres cucian dan histori transaksi laundry Anda secara mudah.
            </p>
        </div>

        {{-- Form Registrasi --}}
        <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4" novalidate>
            @csrf

            {{-- Honeypot Trap (Anti-Bot Zero-Friction) --}}
            <div style="position: absolute; left: -9999px; top: -9999px; opacity: 0; pointer-events: none;" aria-hidden="true">
                <label for="_hp_website">Jangan isi kolom ini jika Anda manusia</label>
                <input type="text" name="_hp_website" id="_hp_website" value="" tabindex="-1" autocomplete="off" />
                <input type="hidden" name="_hp_timestamp" value="{{ time() }}" />
            </div>

            {{-- Nama Lengkap --}}
            <div>
                <label for="name" class="block text-xs font-semibold text-slate-700">Nama Lengkap</label>
                <div class="relative mt-1.5">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <x-lucide-user class="size-4" />
                    </div>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        required
                        autofocus
                        autocomplete="name"
                        enterkeyhint="next"
                        placeholder="Masukkan nama lengkap Anda"
                        @class([
                            'w-full rounded-xl border py-2.5 pl-10 pr-4 text-sm text-slate-900 placeholder-slate-400 transition focus:outline-none focus:ring-2',
                            'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('name'),
                            'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('name'),
                        ])
                    />
                </div>
                @error('name')
                    <p class="mt-1 flex items-center gap-1 text-xs text-rose-600">
                        <x-lucide-alert-circle class="size-3.5" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            {{-- Nomor WhatsApp / Telepon --}}
            <div>
                <label for="phone" class="block text-xs font-semibold text-slate-700">Nomor WhatsApp / HP</label>
                <div class="relative mt-1.5">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <x-lucide-phone class="size-4" />
                    </div>
                    <input
                        id="phone"
                        name="phone"
                        type="tel"
                        value="{{ old('phone') }}"
                        required
                        minlength="10"
                        maxlength="15"
                        inputmode="tel"
                        autocomplete="tel"
                        enterkeyhint="next"
                        placeholder="Contoh: 081234567890"
                        @class([
                            'w-full rounded-xl border py-2.5 pl-10 pr-4 text-sm font-mono text-slate-900 placeholder-slate-400 placeholder:font-sans transition focus:outline-none focus:ring-2',
                            'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('phone'),
                            'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('phone'),
                        ])
                    />
                </div>
                @error('phone')
                    <p class="mt-1 flex items-center gap-1 text-xs text-rose-600">
                        <x-lucide-alert-circle class="size-3.5" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            {{-- Email --}}
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-700">Email</label>
                <div class="relative mt-1.5">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                        <x-lucide-mail class="size-4" />
                    </div>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autocomplete="username"
                        spellcheck="false"
                        enterkeyhint="next"
                        placeholder="nama@email.com"
                        @class([
                            'w-full rounded-xl border py-2.5 pl-10 pr-4 text-sm text-slate-900 placeholder-slate-400 transition focus:outline-none focus:ring-2',
                            'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('email'),
                            'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('email'),
                        ])
                    />
                </div>
                @error('email')
                    <p class="mt-1 flex items-center gap-1 text-xs text-rose-600">
                        <x-lucide-alert-circle class="size-3.5" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            {{-- Grid 2 Kolom Password di Desktop --}}
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                {{-- Password --}}
                <div x-data="{ show: false }">
                    <label for="password" class="block text-xs font-semibold text-slate-700">Password</label>
                    <div class="relative mt-1.5">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <x-lucide-lock class="size-4" />
                        </div>
                        <input
                            id="password"
                            name="password"
                            :type="show ? 'text' : 'password'"
                            required
                            autocomplete="new-password"
                            enterkeyhint="next"
                            placeholder="Min. 8 karakter"
                            @class([
                                'w-full rounded-xl border py-2.5 pl-10 pr-10 text-sm text-slate-900 placeholder-slate-400 transition focus:outline-none focus:ring-2',
                                'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('password'),
                                'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('password'),
                            ])
                        />
                        <button
                            type="button"
                            @click="show = !show"
                            class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-slate-600 focus:outline-none cursor-pointer"
                            :aria-label="show ? 'Sembunyikan password' : 'Lihat password'"
                        >
                            <x-lucide-eye x-show="!show" class="size-4" />
                            <x-lucide-eye-off x-cloak x-show="show" class="size-4" />
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1 flex items-center gap-1 text-xs text-rose-600">
                            <x-lucide-alert-circle class="size-3.5" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                {{-- Konfirmasi Password --}}
                <div x-data="{ show: false }">
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-700">Konfirmasi Password</label>
                    <div class="relative mt-1.5">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <x-lucide-shield-check class="size-4" />
                        </div>
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            :type="show ? 'text' : 'password'"
                            required
                            autocomplete="new-password"
                            enterkeyhint="done"
                            placeholder="Ulangi password"
                            class="w-full rounded-xl border border-slate-300 py-2.5 pl-10 pr-10 text-sm text-slate-900 placeholder-slate-400 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                        />
                        <button
                            type="button"
                            @click="show = !show"
                            class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 transition hover:text-slate-600 focus:outline-none cursor-pointer"
                            :aria-label="show ? 'Sembunyikan password' : 'Lihat password'"
                        >
                            <x-lucide-eye x-show="!show" class="size-4" />
                            <x-lucide-eye-off x-cloak x-show="show" class="size-4" />
                        </button>
                    </div>
                </div>
            </div>

            {{-- Tombol Submit --}}
            <button
                type="submit"
                id="register-submit-button"
                class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-brand-600 py-2.5 text-center text-sm font-semibold text-white shadow-xs transition hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-500/30 cursor-pointer"
            >
                <x-lucide-user-plus class="size-4" />
                <span>Daftar Sekarang</span>
            </button>
        </form>

        {{-- Pemisah & Opsi Daftar Cepat via Google --}}
        <div class="relative my-5 flex items-center">
            <div class="grow border-t border-slate-200"></div>
            <span class="mx-3 shrink-0 text-xs font-medium text-slate-500">atau daftar cepat</span>
            <div class="grow border-t border-slate-200"></div>
        </div>

        <a
            id="btn-google-register"
            href="{{ route('auth.google.redirect') }}"
            class="flex min-h-11 w-full items-center justify-center gap-2.5 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50 hover:text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-500/20"
        >
            <svg class="size-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z" />
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z" />
                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z" />
                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z" />
            </svg>
            <span>Daftar dengan Google</span>
        </a>
    </div>

    {{-- Link Masuk Bawah Card --}}
    <div class="mt-6 text-center text-xs text-slate-600">
        Sudah memiliki akun?
        <a href="{{ route('login') }}" class="font-semibold text-brand-700 transition hover:text-brand-800 hover:underline">
            Masuk ke Akun
        </a>
    </div>
</x-layouts::guest>
