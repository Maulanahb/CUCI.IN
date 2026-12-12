<x-layouts::app title="Profil Saya">
    <div class="mx-auto max-w-3xl space-y-6">
        {{-- Header Halaman (Single H1) --}}
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Profil Saya
            </h1>
            <p class="mt-1.5 text-sm text-slate-600">
                Kelola informasi kontak, alamat pengantaran, dan keamanan akun pelanggan CUCI.IN Anda.
            </p>
        </div>

        {{-- Kartu 1: Data Diri & Alamat --}}
        <section aria-labelledby="profile-info-heading" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs sm:p-8">
            <div class="border-b border-slate-100 pb-4">
                <h2 id="profile-info-heading" class="text-base font-bold text-slate-900">
                    Data Diri &amp; Alamat
                </h2>
                <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                    Perubahan nama, nomor WhatsApp, dan alamat akan langsung tersinkronisasi dengan catatan outlet kami.
                </p>
            </div>

            <form
                method="POST"
                action="{{ route('customer.profile.update') }}"
                class="mt-6 space-y-5"
                x-data="{
                    submitting: false,
                    addressValue: @js((string) old('address', $customer?->address ?? '')),
                }"
                @submit="submitting = true"
                novalidate
            >
                @csrf
                @method('PATCH')

                {{-- Email (Read-Only) --}}
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="email" class="block text-xs font-semibold text-slate-700 sm:text-sm">
                            Email Akun
                        </label>
                        <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-600">
                            Tidak dapat diubah mandiri
                        </span>
                    </div>
                    <div class="relative mt-1.5">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                            <x-lucide-mail class="size-4" aria-hidden="true" />
                        </div>
                        <input
                            id="email"
                            type="email"
                            value="{{ $user->email }}"
                            readonly
                            aria-readonly="true"
                            aria-describedby="email-help"
                            class="min-h-11 w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 py-2.5 pl-10 pr-4 text-base text-slate-600 focus:border-slate-300 focus:outline-none focus:ring-2 focus:ring-slate-200 sm:text-sm"
                        />
                    </div>
                    <p id="email-help" class="mt-1.5 text-xs text-slate-500">
                        Email digunakan sebagai identitas masuk akun Anda. Hubungi admin outlet jika perlu mengganti alamat email.
                    </p>
                </div>

                {{-- Nama Lengkap --}}
                <div>
                    <label for="name" class="block text-xs font-semibold text-slate-700 sm:text-sm">
                        Nama Lengkap <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <div class="relative mt-1.5">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                            <x-lucide-user class="size-4" aria-hidden="true" />
                        </div>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name', $user->name) }}"
                            required
                            maxlength="100"
                            autocomplete="name"
                            enterkeyhint="next"
                            @error('name') aria-describedby="name-error" aria-invalid="true" @enderror
                            placeholder="Nama lengkap Anda"
                            @class([
                                'min-h-11 w-full rounded-xl border py-2.5 pl-10 pr-4 text-base text-slate-900 placeholder-slate-400 transition focus:outline-none focus:ring-2 sm:text-sm',
                                'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('name'),
                                'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('name'),
                            ])
                        />
                    </div>
                    @error('name')
                        <p id="name-error" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
                            <x-lucide-alert-circle class="size-3.5 shrink-0" aria-hidden="true" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                {{-- Nomor WhatsApp / HP --}}
                <div>
                    <label for="phone" class="block text-xs font-semibold text-slate-700 sm:text-sm">
                        Nomor WhatsApp / HP <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <div class="relative mt-1.5">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                            <x-lucide-phone class="size-4" aria-hidden="true" />
                        </div>
                        <input
                            id="phone"
                            name="phone"
                            type="tel"
                            inputmode="tel"
                            value="{{ is_string(old('phone')) ? old('phone') : ($customer?->phone ?? '') }}"
                            required
                            autocomplete="tel"
                            enterkeyhint="next"
                            aria-describedby="phone-help @error('phone') phone-error @enderror"
                            @error('phone') aria-invalid="true" @enderror
                            placeholder="081234567890"
                            @class([
                                'min-h-11 w-full rounded-xl border py-2.5 pl-10 pr-4 text-base text-slate-900 placeholder-slate-400 transition focus:outline-none focus:ring-2 sm:text-sm',
                                'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('phone'),
                                'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('phone'),
                            ])
                        />
                    </div>
                    <p id="phone-help" class="mt-1.5 text-xs text-slate-500">
                        Gunakan nomor seluler Indonesia aktif (08... atau +628...). 4 digit terakhir nomor ini dipakai untuk verifikasi pelacakan nota fisik.
                    </p>
                    @error('phone')
                        <p id="phone-error" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
                            <x-lucide-alert-circle class="size-3.5 shrink-0" aria-hidden="true" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                {{-- Alamat (Opsional) --}}
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="address" class="block text-xs font-semibold text-slate-700 sm:text-sm">
                            Alamat <span class="font-normal text-slate-500">(Opsional)</span>
                        </label>
                        <span
                            class="text-xs tabular-nums text-slate-500"
                            aria-live="off"
                            x-text="addressValue.length + '/500'"
                        >
                            {{ mb_strlen((string) old('address', $customer?->address ?? '')) }}/500
                        </span>
                    </div>
                    <div class="relative mt-1.5">
                        <div class="pointer-events-none absolute top-3 left-0 flex items-center pl-3.5 text-slate-500">
                            <x-lucide-map-pin class="size-4" aria-hidden="true" />
                        </div>
                        <textarea
                            id="address"
                            name="address"
                            rows="3"
                            maxlength="500"
                            autocomplete="street-address"
                            x-model="addressValue"
                            aria-describedby="address-help @error('address') address-error @enderror"
                            @error('address') aria-invalid="true" @enderror
                            placeholder="Contoh: Jl. Soekarno Hatta No. 12, RT 02/RW 04, Lowokwaru, Malang"
                            @class([
                                'w-full rounded-xl border py-2.5 pl-10 pr-4 text-base text-slate-900 placeholder-slate-400 transition focus:outline-none focus:ring-2 sm:text-sm',
                                'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('address'),
                                'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('address'),
                            ])
                        >{{ old('address', $customer?->address ?? '') }}</textarea>
                    </div>
                    <p id="address-help" class="mt-1.5 text-xs text-slate-500">
                        Opsional (maksimal 500 karakter). Kosongkan jika Anda tidak ingin menyimpan alamat di profil.
                    </p>
                    @error('address')
                        <p id="address-error" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
                            <x-lucide-alert-circle class="size-3.5 shrink-0" aria-hidden="true" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>

                {{-- Tombol Simpan Data Diri --}}
                <div class="flex justify-end pt-2">
                    <button
                        type="submit"
                        id="save-profile-button"
                        :disabled="submitting"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:cursor-not-allowed disabled:opacity-70 sm:w-auto cursor-pointer"
                    >
                        <x-lucide-check class="size-4" aria-hidden="true" />
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Perubahan'">Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </section>

        {{-- Kartu 2: Keamanan Akun --}}
        <section aria-labelledby="account-security-heading" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs sm:p-8">
            <div class="border-b border-slate-100 pb-4">
                <h2 id="account-security-heading" class="text-base font-bold text-slate-900">
                    Keamanan Akun
                </h2>
                <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                    @if ($isGoogleAccount)
                        Status metode autentikasi untuk akun pelanggan Anda.
                    @else
                        Ganti kata sandi secara berkala untuk menjaga keamanan riwayat cucian Anda.
                    @endif
                </p>
            </div>

            @if ($isGoogleAccount)
                <div class="mt-6 rounded-xl border border-brand-200 bg-brand-50/70 p-4 sm:p-5">
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 shrink-0 text-brand-700">
                            <x-lucide-shield-check class="size-5" aria-hidden="true" />
                        </div>
                        <div class="space-y-1">
                            <p class="text-sm font-bold text-brand-900">
                                Terhubung dengan Akun Google
                            </p>
                            <p class="text-xs leading-relaxed text-brand-800 sm:text-sm">
                                Akun Anda masuk menggunakan autentikasi Google (<span class="font-semibold">{{ $user->email }}</span>). Perubahan kata sandi dikelola langsung melalui pengaturan keamanan Akun Google Anda.
                            </p>
                        </div>
                    </div>
                </div>
            @else
                <form
                    method="POST"
                    action="{{ route('customer.profile.password.update') }}"
                    class="mt-6 space-y-5"
                    x-data="{ submitting: false }"
                    @submit="submitting = true"
                    novalidate
                >
                    @csrf
                    @method('PATCH')

                    {{-- Kata Sandi Saat Ini --}}
                    <div x-data="{ show: false }">
                        <label for="current_password" class="block text-xs font-semibold text-slate-700 sm:text-sm">
                            Kata Sandi Saat Ini <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <div class="relative mt-1.5">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                                <x-lucide-lock class="size-4" aria-hidden="true" />
                            </div>
                            <input
                                id="current_password"
                                name="current_password"
                                :type="show ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                enterkeyhint="next"
                                @error('current_password') aria-describedby="current-password-error" aria-invalid="true" @enderror
                                placeholder="Masukkan kata sandi saat ini"
                                @class([
                                    'min-h-11 w-full rounded-xl border py-2.5 pl-10 pr-11 text-base text-slate-900 placeholder-slate-400 transition focus:outline-none focus:ring-2 sm:text-sm',
                                    'border-slate-300 focus:border-brand-600 focus:ring-brand-500/20' => ! $errors->has('current_password'),
                                    'border-rose-400 bg-rose-50/30 text-rose-900 focus:border-rose-500 focus:ring-rose-500/20' => $errors->has('current_password'),
                                ])
                            />
                            <button
                                type="button"
                                @click="show = !show"
                                class="absolute inset-y-0 right-0 flex min-w-11 items-center justify-center rounded-r-xl px-3.5 text-slate-500 transition hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 cursor-pointer"
                                :aria-pressed="show ? 'true' : 'false'"
                                :aria-label="show ? 'Sembunyikan kata sandi saat ini' : 'Lihat kata sandi saat ini'"
                            >
                                <x-lucide-eye x-show="!show" class="size-4" aria-hidden="true" />
                                <x-lucide-eye-off x-cloak x-show="show" class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                        @error('current_password')
                            <p id="current-password-error" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
                                <x-lucide-alert-circle class="size-3.5 shrink-0" aria-hidden="true" />
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- Kata Sandi Baru --}}
                    <div x-data="{ show: false }">
                        <label for="password" class="block text-xs font-semibold text-slate-700 sm:text-sm">
                            Kata Sandi Baru <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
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
                                :aria-label="show ? 'Sembunyikan kata sandi baru' : 'Lihat kata sandi baru'"
                            >
                                <x-lucide-eye x-show="!show" class="size-4" aria-hidden="true" />
                                <x-lucide-eye-off x-cloak x-show="show" class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                        <p id="password-help" class="mt-1.5 text-xs text-slate-500">
                            Minimal 8 karakter dan berbeda dari kata sandi saat ini. Sesi di perangkat lain akan otomatis dikeluarkan.
                        </p>
                        @error('password')
                            <p id="password-error" class="mt-1.5 flex items-center gap-1 text-xs text-rose-600">
                                <x-lucide-alert-circle class="size-3.5 shrink-0" aria-hidden="true" />
                                <span>{{ $message }}</span>
                            </p>
                        @enderror
                    </div>

                    {{-- Konfirmasi Kata Sandi Baru --}}
                    <div x-data="{ show: false }">
                        <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 sm:text-sm">
                            Konfirmasi Kata Sandi Baru <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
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
                                placeholder="Ulangi kata sandi baru"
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
                                :aria-label="show ? 'Sembunyikan konfirmasi kata sandi baru' : 'Lihat konfirmasi kata sandi baru'"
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

                    {{-- Tombol Simpan Kata Sandi --}}
                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            id="update-password-button"
                            :disabled="submitting"
                            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-brand-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 disabled:cursor-not-allowed disabled:opacity-70 sm:w-auto cursor-pointer"
                        >
                            <x-lucide-shield-check class="size-4" aria-hidden="true" />
                            <span x-text="submitting ? 'Memperbarui...' : 'Perbarui Kata Sandi'">Perbarui Kata Sandi</span>
                        </button>
                    </div>
                </form>
            @endif
        </section>
    </div>
</x-layouts::app>
