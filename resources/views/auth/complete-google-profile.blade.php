<x-layouts::guest title="Lengkapi Nomor WhatsApp" :show-home-link="false">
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
                Lengkapi Nomor WhatsApp
            </h1>
            <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                Satu langkah lagi agar nota laundry dan notifikasi cucian Anda dapat terhubung otomatis.
            </p>
        </div>

        {{-- Ringkasan Akun Google Terhubung --}}
        <div class="mt-5 flex items-center gap-3 rounded-xl border border-brand-100 bg-brand-50/50 px-3.5 py-3">
            <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-700">
                {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
            </div>
        </div>

        {{-- Form Pelengkapan Nomor HP --}}
        <form
            method="POST"
            action="{{ route('auth.google.complete-profile.store') }}"
            class="mt-6 space-y-4"
            x-data="{ submitting: false }"
            @submit="submitting = true"
            novalidate
        >
            @csrf

            <div>
                <label for="phone" class="block text-xs font-semibold text-slate-700">
                    Nomor WhatsApp / HP <span class="text-rose-500" aria-hidden="true">*</span>
                </label>
                <div class="relative mt-1.5">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                        <x-lucide-phone class="size-4" aria-hidden="true" />
                    </div>
                    <input
                        id="phone"
                        name="phone"
                        type="tel"
                        value="{{ is_string(old('phone')) ? old('phone') : '' }}"
                        required
                        autofocus
                        minlength="10"
                        inputmode="tel"
                        autocomplete="tel"
                        enterkeyhint="done"
                        aria-describedby="phone-help @error('phone') phone-error @enderror"
                        @error('phone') aria-invalid="true" @enderror
                        placeholder="Contoh: 081234567890"
                        @class([
                            'min-h-11 w-full rounded-xl border py-2.5 pl-10 pr-4 text-base font-mono text-slate-900 placeholder-slate-400 placeholder:font-sans transition focus:outline-none focus:ring-2 sm:text-sm',
                            'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('phone'),
                            'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('phone'),
                        ])
                    />
                </div>
                <p id="phone-help" class="mt-1.5 text-xs text-slate-500">
                    Gunakan nomor seluler Indonesia aktif (contoh: 081234567890). Jika kasir outlet pernah mencatat nomor ini, riwayat cucian Anda akan terhubung otomatis.
                </p>
                @error('phone')
                    <p id="phone-error" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
                        <x-lucide-alert-circle class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <div>
                <label for="address" class="block text-xs font-semibold text-slate-700">
                    Alamat <span class="font-normal text-slate-500">(Opsional)</span>
                </label>
                <div class="relative mt-1.5">
                    <div class="pointer-events-none absolute top-3 left-0 flex items-center pl-3.5 text-slate-500">
                        <x-lucide-map-pin class="size-4" aria-hidden="true" />
                    </div>
                    <textarea
                        id="address"
                        name="address"
                        rows="2"
                        maxlength="500"
                        autocomplete="street-address"
                        @error('address') aria-describedby="address-error" aria-invalid="true" @enderror
                        placeholder="Contoh: Jl. Soekarno Hatta No. 9, Malang"
                        @class([
                            'w-full rounded-xl border py-2.5 pl-10 pr-4 text-base text-slate-900 placeholder-slate-400 transition focus:outline-none focus:ring-2 sm:text-sm',
                            'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('address'),
                            'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('address'),
                        ])
                    >{{ old('address') }}</textarea>
                </div>
                @error('address')
                    <p id="address-error" role="alert" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
                        <x-lucide-alert-circle class="size-3.5 shrink-0" aria-hidden="true" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            <button
                type="submit"
                id="complete-profile-submit-button"
                :disabled="submitting"
                class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 py-2.5 text-center text-sm font-semibold text-white shadow-xs transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:cursor-not-allowed disabled:opacity-70 cursor-pointer"
            >
                <x-lucide-check-circle class="size-4" aria-hidden="true" />
                <span>Simpan & Lanjutkan ke Dashboard</span>
            </button>
        </form>

        {{-- Aksi Sekunder Eksplisit: Lewati Pengisian Nomor WA --}}
        <div class="mt-3">
            <a
                href="{{ route('customer.dashboard') }}"
                id="complete-profile-skip-link"
                class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-center text-sm font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
            >
                <span>Lewati dulu, lanjut ke Dashboard</span>
                <x-lucide-arrow-right class="size-4 text-slate-500" aria-hidden="true" />
            </a>
            <p class="mt-2 text-center text-xs text-slate-500">
                Anda tetap dapat melengkapi nomor WhatsApp kapan saja melalui banner beranda atau menu Profil Saya.
            </p>
        </div>
    </div>

    {{-- Opsi Keluar / Ganti Akun --}}
    <div class="mt-5 text-center">
        <form method="POST" action="{{ route('logout') }}" class="inline" novalidate>
            @csrf
            <button
                type="submit"
                class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center rounded-lg px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:text-slate-800 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 cursor-pointer"
            >
                Ganti akun / Keluar
            </button>
        </form>
    </div>
</x-layouts::guest>
