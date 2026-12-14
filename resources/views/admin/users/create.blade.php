<x-layouts::app title="Tambah Pengguna Baru">
    <div class="mx-auto max-w-2xl space-y-6">
        {{-- Breadcrumb & Header --}}
        <div>
            <nav aria-label="Breadcrumb" class="mb-2 text-xs font-medium text-slate-500">
                <ol class="flex flex-wrap items-center gap-1.5">
                    <li><span class="font-semibold text-brand-700">CUCI.IN</span></li>
                    <li aria-hidden="true">/</li>
                    <li>
                        <a
                            href="{{ route('admin.users.index') }}"
                            class="rounded transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                        >
                            Manajemen Pengguna
                        </a>
                    </li>
                    <li aria-hidden="true">/</li>
                    <li>
                        <span class="font-semibold text-slate-700" aria-current="page">Tambah Akun</span>
                    </li>
                </ol>
            </nav>

            <div class="flex items-start gap-3">
                <a
                    href="{{ route('admin.users.index') }}"
                    class="flex size-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
                    data-tooltip="Kembali ke Daftar Pengguna"
                    aria-label="Kembali ke Daftar Pengguna"
                >
                    <x-lucide-arrow-left class="size-4.5" aria-hidden="true" />
                </a>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Tambah Akun Pengguna Baru</h1>
                    <p class="mt-1 text-sm text-slate-600">
                        Buat akun staf operasional, kasir, atau administrator baru untuk sistem CUCI.IN.
                    </p>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <x-ui.alert variant="destructive" title="Data pengguna belum valid:" dismissible>
                <ul class="list-inside list-disc space-y-0.5 pl-1 text-sm font-normal">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- Form Kartu Tambah Pengguna --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-8">
            <form
                novalidate
                method="POST"
                action="{{ route('admin.users.store') }}"
                class="space-y-5"
                x-data="{
                    submitting: false,
                    showPassword: false,
                    showPasswordConfirm: false
                }"
                @submit="submitting = true"
            >
                @csrf

                {{-- Nama Lengkap --}}
                <div>
                    <label for="name" class="block text-sm font-semibold text-slate-700">
                        Nama Lengkap <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        value="{{ old('name') }}"
                        autocomplete="name"
                        required
                        @error('name')
                            aria-invalid="true"
                            aria-describedby="name-error"
                        @enderror
                        placeholder="Contoh: Rian Anggara"
                        class="mt-1.5 min-h-11 w-full rounded-xl border px-3.5 py-2.5 text-base text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm {{ $errors->has('name') ? 'border-rose-300 bg-rose-50/30 text-rose-900' : 'border-slate-200 bg-white' }}"
                    >
                    @error('name')
                        <p id="name-error" class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Alamat Email --}}
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700">
                        Alamat Email <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <input
                        type="email"
                        name="email"
                        id="email"
                        value="{{ old('email') }}"
                        autocomplete="email"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        required
                        @error('email')
                            aria-invalid="true"
                            aria-describedby="email-error"
                        @enderror
                        placeholder="nama@cuci.in"
                        class="mt-1.5 min-h-11 w-full rounded-xl border px-3.5 py-2.5 text-base text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm {{ $errors->has('email') ? 'border-rose-300 bg-rose-50/30 text-rose-900' : 'border-slate-200 bg-white' }}"
                    >
                    @error('email')
                        <p id="email-error" class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Peran (Role) --}}
                <div>
                    <label for="role" class="block text-sm font-semibold text-slate-700">
                        Peran &amp; Hak Akses <span class="text-rose-600" aria-hidden="true">*</span>
                    </label>
                    <select
                        name="role"
                        id="role"
                        required
                        aria-describedby="{{ $errors->has('role') ? 'role-help role-error' : 'role-help' }}"
                        @error('role')
                            aria-invalid="true"
                        @enderror
                        class="mt-1.5 min-h-11 w-full rounded-xl border bg-white py-2.5 pl-3.5 pr-8 text-base text-slate-900 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm {{ $errors->has('role') ? 'border-rose-300' : 'border-slate-200' }}"
                    >
                        <option value="staff" @selected(old('role', 'staff') === 'staff')>Staf / Kasir</option>
                        <option value="admin" @selected(old('role') === 'admin')>Administrator</option>
                        <option value="customer" @selected(old('role') === 'customer')>Pelanggan</option>
                    </select>
                    <p id="role-help" class="mt-1 text-xs text-slate-500">
                        Staf/Kasir: operasional &amp; POS. Admin: akses penuh sistem. Pelanggan: portal mandiri.
                    </p>
                    @error('role')
                        <p id="role-error" class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Kata Sandi & Konfirmasi --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-700">
                            Kata Sandi <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <div class="relative mt-1.5">
                            <input
                                :type="showPassword ? 'text' : 'password'"
                                name="password"
                                id="password"
                                autocomplete="new-password"
                                minlength="8"
                                required
                                aria-describedby="{{ $errors->has('password') ? 'password-help password-error' : 'password-help' }}"
                                @error('password')
                                    aria-invalid="true"
                                @enderror
                                placeholder="Minimal 8 karakter"
                                class="min-h-11 w-full rounded-xl border py-2.5 pl-3.5 pr-11 text-base text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm {{ $errors->has('password') ? 'border-rose-300 bg-rose-50/30 text-rose-900' : 'border-slate-200 bg-white' }}"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :aria-pressed="showPassword ? 'true' : 'false'"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                class="absolute inset-y-0 right-0 inline-flex size-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 cursor-pointer"
                            >
                                <x-lucide-eye x-show="!showPassword" class="size-4" aria-hidden="true" />
                                <x-lucide-eye-off x-show="showPassword" x-cloak class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                        <p id="password-help" class="mt-1 text-xs text-slate-500">Minimal 8 karakter.</p>
                        @error('password')
                            <p id="password-error" class="mt-1 text-xs font-medium text-rose-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-slate-700">
                            Konfirmasi Kata Sandi <span class="text-rose-600" aria-hidden="true">*</span>
                        </label>
                        <div class="relative mt-1.5">
                            <input
                                :type="showPasswordConfirm ? 'text' : 'password'"
                                name="password_confirmation"
                                id="password_confirmation"
                                autocomplete="new-password"
                                minlength="8"
                                required
                                placeholder="Ulangi kata sandi"
                                class="min-h-11 w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-3.5 pr-11 text-base text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                            >
                            <button
                                type="button"
                                @click="showPasswordConfirm = !showPasswordConfirm"
                                :aria-pressed="showPasswordConfirm ? 'true' : 'false'"
                                aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                                class="absolute inset-y-0 right-0 inline-flex size-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 cursor-pointer"
                            >
                                <x-lucide-eye x-show="!showPasswordConfirm" class="size-4" aria-hidden="true" />
                                <x-lucide-eye-off x-show="showPasswordConfirm" x-cloak class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Status Keaktifan Akun Awal --}}
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5">
                    <label for="create_is_active" class="flex min-h-11 cursor-pointer items-center gap-3 select-none">
                        <span class="relative inline-flex shrink-0 items-center">
                            <input
                                type="checkbox"
                                id="create_is_active"
                                name="is_active"
                                value="1"
                                @checked(old('is_active', '1') == '1')
                                class="peer sr-only"
                            >
                            <span class="h-5 w-9 rounded-full bg-slate-300 transition-colors peer-checked:bg-emerald-600 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600"></span>
                            <span class="pointer-events-none absolute left-0.5 top-0.5 size-4 rounded-full bg-white transition-transform peer-checked:translate-x-4"></span>
                        </span>
                        <span>
                            <span class="block text-sm font-semibold text-slate-800">Aktifkan Akun Langsung</span>
                            <span class="block text-xs text-slate-500">Jika dinonaktifkan, akun ini tidak dapat digunakan untuk masuk ke sistem.</span>
                        </span>
                    </label>
                </div>

                {{-- Tombol Aksi --}}
                <div class="flex flex-col-reverse gap-2.5 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <x-ui.button :href="route('admin.users.index')" variant="secondary" class="w-full sm:w-auto">
                        Batal
                    </x-ui.button>
                    <x-ui.button type="submit" x-bind:disabled="submitting" class="w-full sm:w-auto">
                        <template x-if="submitting">
                            <x-lucide-loader-2 class="size-4 animate-spin" aria-hidden="true" />
                        </template>
                        <template x-if="!submitting">
                            <x-lucide-user-plus class="size-4" aria-hidden="true" />
                        </template>
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Pengguna Baru'">Simpan Pengguna Baru</span>
                    </x-ui.button>
                </div>
            </form>
        </div>
    </div>
</x-layouts::app>
