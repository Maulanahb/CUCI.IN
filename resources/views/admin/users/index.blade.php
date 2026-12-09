@php
    $hasFilters = $search !== '' || $roleFilter !== 'all' || $statusFilter !== 'all';

    $roleTabs = [
        'all' => ['label' => 'Semua Peran', 'short' => 'Semua', 'count' => $counts['all']],
        'admin' => ['label' => 'Administrator', 'short' => 'Admin', 'count' => $counts['admin']],
        'staff' => ['label' => 'Staf / Kasir', 'short' => 'Staf / Kasir', 'count' => $counts['staff']],
        'customer' => ['label' => 'Pelanggan', 'short' => 'Pelanggan', 'count' => $counts['customer']],
    ];

    $usersDeleteMap = $users->filter(fn ($u) => $u->id !== auth()->id() && ! $u->hasOperationalHistory())
        ->mapWithKeys(fn ($u) => [
            $u->id => [
                'id' => $u->id,
                'name' => $u->name,
                'url' => route('admin.users.destroy', $u),
            ],
        ])
        ->all();
@endphp

<x-layouts::app title="Kelola Pengguna & Hak Akses">
    <div
        class="space-y-6"
        x-data="{
            usersDeleteMap: {{ Js::from($usersDeleteMap) }},
            deleteModalOpen: false,
            deleteUser: { id: null, name: '', url: '' },
            isDeleting: false,

            openDeleteModal(id) {
                const target = this.usersDeleteMap[id] || null;
                if (!target) {
                    return;
                }
                this.deleteUser = target;
                this.isDeleting = false;
                this.deleteModalOpen = true;
            },
            closeDeleteModal() {
                if (this.isDeleting) {
                    return;
                }
                this.deleteModalOpen = false;
            }
        }"
    >
        {{-- Header Halaman --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                    Manajemen Pengguna &amp; Otorisasi Peran
                </h1>
                <p class="mt-1.5 text-sm text-slate-600">
                    Kelola akun staf, kasir, dan pelanggan beserta status keaktifannya.
                </p>
            </div>

            <x-ui.button :href="route('admin.users.create')" class="w-full shrink-0 whitespace-nowrap sm:w-auto">
                <x-lucide-user-plus class="size-4 shrink-0" aria-hidden="true" />
                <span>Tambah Pengguna</span>
            </x-ui.button>
        </div>

        {{-- Alert Status --}}
        @if (session('success'))
            <x-ui.alert variant="success" dismissible>
                {{ session('success') }}
            </x-ui.alert>
        @endif

        @if (session('error'))
            <x-ui.alert variant="destructive" dismissible>
                {{ session('error') }}
            </x-ui.alert>
        @endif

        {{-- Strip Ringkasan KPI --}}
        <section aria-label="Ringkasan akun pengguna" class="grid grid-cols-2 overflow-hidden rounded-2xl border border-slate-200 bg-white lg:grid-cols-4">
            <div class="border-b border-r border-slate-200 p-4 sm:p-5 lg:border-b-0 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Total akun</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-slate-900 sm:mt-4 sm:text-3xl">
                    {{ number_format($counts['all'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-slate-500">Seluruh pengguna terdaftar</p>
            </div>
            <div class="border-b border-slate-200 p-4 sm:p-5 lg:border-b-0 lg:border-r lg:p-6">
                <p class="text-sm font-medium text-slate-600">Administrator</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-brand-700 sm:mt-4 sm:text-3xl">
                    {{ number_format($counts['admin'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-slate-500">Akses penuh sistem</p>
            </div>
            <div class="border-r border-slate-200 p-4 sm:p-5 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Staf &amp; kasir</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-sky-700 sm:mt-4 sm:text-3xl">
                    {{ number_format($counts['staff'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-slate-500">Operasional outlet &amp; POS</p>
            </div>
            <div class="p-4 sm:p-5 lg:p-6">
                <p class="text-sm font-medium text-slate-600">Akun aktif</p>
                <p class="mt-3 text-2xl font-semibold tracking-tight tabular-nums text-emerald-700 sm:mt-4 sm:text-3xl">
                    {{ number_format($counts['active'], 0, ',', '.') }}
                </p>
                <p class="mt-1.5 text-xs text-slate-500">Dapat masuk ke sistem</p>
            </div>
        </section>

        {{-- Daftar Pengguna --}}
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            {{-- Header Tabel, Pencarian & Filter --}}
            <div class="border-b border-slate-100 p-4 sm:p-5">
                <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                    <div>
                        <h2 id="users-table-heading" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                            Daftar Pengguna
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                            Atur peran akses, status keaktifan, dan detail akun pengguna.
                        </p>
                    </div>

                    {{-- Pencarian & Filter Status --}}
                    <search class="block w-full shrink-0 xl:w-auto">
                        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <input type="hidden" name="role" value="{{ $roleFilter }}">

                            <div class="relative min-w-0 flex-1 sm:w-64">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                                    <x-lucide-search class="size-4" aria-hidden="true" />
                                </div>
                                <input
                                    type="search"
                                    name="q"
                                    aria-label="Cari pengguna berdasarkan nama atau email"
                                    value="{{ $search }}"
                                    spellcheck="false"
                                    autocomplete="off"
                                    enterkeyhint="search"
                                    placeholder="Cari nama atau email..."
                                    class="min-h-11 w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2.5 pl-10 {{ $search !== '' ? 'pr-11' : 'pr-4' }} text-base text-slate-900 transition placeholder:text-slate-500 focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"
                                >
                                @if ($search !== '')
                                    <a
                                        href="{{ route('admin.users.index', array_filter(['role' => $roleFilter !== 'all' ? $roleFilter : null, 'status' => $statusFilter !== 'all' ? $statusFilter : null])) }}"
                                        class="absolute inset-y-0 right-0 inline-flex size-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
                                        title="Hapus pencarian"
                                        aria-label="Hapus pencarian"
                                    >
                                        <x-lucide-x class="size-4" aria-hidden="true" />
                                    </a>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap">
                                <select
                                    name="status"
                                    aria-label="Filter status keaktifan"
                                    class="min-h-11 min-w-40 flex-1 rounded-xl border border-slate-200 bg-white py-2.5 pl-3.5 pr-8 text-base text-slate-800 transition focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:w-40 sm:flex-initial sm:text-sm"
                                >
                                    <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                                    <option value="active" @selected($statusFilter === 'active')>Hanya Aktif</option>
                                    <option value="inactive" @selected($statusFilter === 'inactive')>Hanya Nonaktif</option>
                                </select>

                                <x-ui.button type="submit" variant="secondary" size="md" class="shrink-0">
                                    Terapkan
                                </x-ui.button>

                                @if ($hasFilters)
                                    <x-ui.button :href="route('admin.users.index')" variant="ghost" size="md" class="shrink-0" title="Reset semua filter">
                                        Reset
                                    </x-ui.button>
                                @endif
                            </div>
                        </form>
                    </search>
                </div>

                {{-- Tab Filter Peran --}}
                <x-ui.tabs variant="segmented" aria-label="Filter peran pengguna" class="mt-4 grid! w-full grid-cols-2 sm:inline-flex! sm:w-auto">
                    @foreach ($roleTabs as $key => $tab)
                        <x-ui.tab
                            :href="route('admin.users.index', array_filter(['role' => $key, 'status' => $statusFilter !== 'all' ? $statusFilter : null, 'q' => $search !== '' ? $search : null]))"
                            :active="$roleFilter === $key"
                            :badge="$tab['count']"
                            class="w-full justify-center text-xs sm:w-auto sm:text-sm"
                        >
                            <span class="sm:hidden">{{ $tab['short'] }}</span>
                            <span class="hidden sm:inline">{{ $tab['label'] }}</span>
                        </x-ui.tab>
                    @endforeach
                </x-ui.tabs>
            </div>

            @if ($users->isEmpty())
                <div class="p-8 text-center sm:p-12">
                    <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                        <x-lucide-users class="size-7" aria-hidden="true" />
                    </div>
                    <h3 class="mt-4 text-sm font-bold text-slate-900 sm:text-base">Tidak ada data pengguna</h3>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">
                        {{ $search !== '' ? "Tidak ditemukan pengguna dengan kata kunci '{$search}'." : 'Belum ada pengguna terdaftar untuk filter ini.' }}
                    </p>
                    @if ($hasFilters)
                        <div class="mt-4">
                            <x-ui.button :href="route('admin.users.index')" variant="secondary" size="sm">
                                Bersihkan Filter
                            </x-ui.button>
                        </div>
                    @endif
                </div>
            @else
                {{-- Tabel Desktop (>=xl) --}}
                <div
                    tabindex="0"
                    role="region"
                    aria-labelledby="users-table-heading"
                    class="hidden overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600 xl:block"
                >
                    <table class="w-full text-left text-sm">
                        <caption class="sr-only">Daftar akun pengguna sistem CUCI.IN</caption>
                        <thead class="border-b border-slate-200/80 bg-slate-50/75 text-xs font-bold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th scope="col" class="py-3.5 pl-5 pr-3">Pengguna</th>
                                <th scope="col" class="px-3 py-3.5">Peran</th>
                                <th scope="col" class="px-3 py-3.5">Status Keaktifan</th>
                                <th scope="col" class="px-3 py-3.5">Tanggal Dibuat</th>
                                <th scope="col" class="py-3.5 pl-3 pr-5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @foreach ($users as $user)
                                @php
                                    $isSelf = $user->id === auth()->id();
                                    $isLocked = $user->hasOperationalHistory();
                                    $roleBadge = match ($user->role) {
                                        'admin' => ['label' => 'Administrator', 'tone' => 'brand'],
                                        'staff' => ['label' => 'Staf / Kasir', 'tone' => 'info'],
                                        'customer' => ['label' => 'Pelanggan', 'tone' => 'neutral'],
                                        default => ['label' => ucfirst((string) $user->role), 'tone' => 'neutral'],
                                    };
                                @endphp
                                <tr class="transition hover:bg-brand-50/30">
                                    {{-- Nama & Email --}}
                                    <td class="max-w-[280px] py-3.5 pl-5 pr-3">
                                        <div class="flex items-center gap-3">
                                            <div class="flex size-9 shrink-0 items-center justify-center rounded-full border border-brand-200/70 bg-brand-50 font-mono text-xs font-bold text-brand-700">
                                                {{ str($user->name)->substr(0, 1)->upper() }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <p class="truncate font-semibold text-slate-900">{{ $user->name }}</p>
                                                    @if ($isSelf)
                                                        <x-ui.badge tone="brand" size="xs">Anda</x-ui.badge>
                                                    @endif
                                                </div>
                                                <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Peran --}}
                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        <x-ui.badge :tone="$roleBadge['tone']" size="sm">
                                            {{ $roleBadge['label'] }}
                                        </x-ui.badge>
                                    </td>

                                    {{-- Sakelar Status Keaktifan --}}
                                    <td class="whitespace-nowrap px-3 py-3.5">
                                        <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                role="switch"
                                                aria-checked="{{ $user->is_active ? 'true' : 'false' }}"
                                                @disabled($isSelf)
                                                aria-label="{{ $user->is_active ? 'Nonaktifkan akun ' . $user->name : 'Aktifkan akun ' . $user->name }}"
                                                class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-2.5 rounded-lg px-1.5 py-1 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 {{ $isSelf ? 'cursor-not-allowed opacity-60' : 'cursor-pointer hover:bg-slate-100/80' }}"
                                            >
                                                <span @class([
                                                    'relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors',
                                                    'bg-emerald-600' => $user->is_active,
                                                    'bg-slate-300' => ! $user->is_active,
                                                ])>
                                                    <span @class([
                                                        'inline-block size-4 rounded-full bg-white transition-transform',
                                                        'translate-x-4.5' => $user->is_active,
                                                        'translate-x-0.5' => ! $user->is_active,
                                                    ])></span>
                                                </span>
                                                <span @class([
                                                    'text-emerald-700' => $user->is_active,
                                                    'text-slate-600' => ! $user->is_active,
                                                ])>
                                                    {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </button>
                                        </form>
                                    </td>

                                    {{-- Tanggal Dibuat --}}
                                    <td class="whitespace-nowrap px-3 py-3.5 text-xs tabular-nums text-slate-500">
                                        {{ $user->created_at?->translatedFormat('d M Y') ?? '-' }}
                                    </td>

                                    {{-- Aksi --}}
                                    <td class="whitespace-nowrap py-3.5 pl-3 pr-5 text-right">
                                        <div class="inline-flex items-center justify-end gap-2">
                                            <x-ui.button :href="route('admin.users.edit', $user)" variant="secondary" size="row">
                                                <x-lucide-pencil class="size-3.5" aria-hidden="true" />
                                                <span>Edit</span>
                                            </x-ui.button>

                                            @if (! $isSelf)
                                                @if ($isLocked)
                                                    <span
                                                        class="inline-flex min-h-9 cursor-not-allowed select-none items-center justify-center gap-1 rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600"
                                                        title="Terkunci: Akun memiliki riwayat transaksi atau aktivitas operasional. Nonaktifkan akun sebagai gantinya."
                                                        aria-label="Akun {{ $user->name }} terkunci karena memiliki riwayat operasional"
                                                    >
                                                        <x-lucide-lock class="size-3.5 text-slate-500" aria-hidden="true" />
                                                        <span>Terkunci</span>
                                                    </span>
                                                @else
                                                    <x-ui.button
                                                        type="button"
                                                        variant="danger-outline"
                                                        size="row"
                                                        @click="openDeleteModal({{ $user->id }})"
                                                    >
                                                        <x-lucide-trash-2 class="size-3.5" aria-hidden="true" />
                                                        <span>Hapus</span>
                                                    </x-ui.button>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Kartu Mobile & Tablet (<xl) --}}
                <div class="divide-y divide-slate-100 xl:hidden">
                    @foreach ($users as $user)
                        @php
                            $isSelf = $user->id === auth()->id();
                            $isLocked = $user->hasOperationalHistory();
                            $roleBadge = match ($user->role) {
                                'admin' => ['label' => 'Administrator', 'tone' => 'brand'],
                                'staff' => ['label' => 'Staf / Kasir', 'tone' => 'info'],
                                'customer' => ['label' => 'Pelanggan', 'tone' => 'neutral'],
                                default => ['label' => ucfirst((string) $user->role), 'tone' => 'neutral'],
                            };
                        @endphp
                        <div class="space-y-3 p-4 sm:p-5">
                            {{-- Baris 1: Profil & Role Badge --}}
                            <div class="flex items-start justify-between gap-2.5">
                                <div class="flex min-w-0 flex-1 items-center gap-3">
                                    <div class="flex size-10 shrink-0 items-center justify-center rounded-full border border-brand-200/70 bg-brand-50 font-mono text-xs font-bold text-brand-700">
                                        {{ str($user->name)->substr(0, 1)->upper() }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p class="truncate text-sm font-bold text-slate-900">{{ $user->name }}</p>
                                            @if ($isSelf)
                                                <x-ui.badge tone="brand" size="xs">Anda</x-ui.badge>
                                            @endif
                                        </div>
                                        <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                                    </div>
                                </div>

                                <x-ui.badge :tone="$roleBadge['tone']" size="sm" class="shrink-0">
                                    {{ $roleBadge['label'] }}
                                </x-ui.badge>
                            </div>

                            {{-- Baris 2: Status & Tanggal Terdaftar --}}
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-slate-50/80 px-3 py-2">
                                <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" class="inline-block">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        role="switch"
                                        aria-checked="{{ $user->is_active ? 'true' : 'false' }}"
                                        @disabled($isSelf)
                                        aria-label="{{ $user->is_active ? 'Nonaktifkan akun ' . $user->name : 'Aktifkan akun ' . $user->name }}"
                                        class="inline-flex min-h-9 pointer-coarse:min-h-11 items-center gap-2 rounded-lg text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 {{ $isSelf ? 'cursor-not-allowed opacity-60' : 'cursor-pointer' }}"
                                    >
                                        <span @class([
                                            'relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors',
                                            'bg-emerald-600' => $user->is_active,
                                            'bg-slate-300' => ! $user->is_active,
                                        ])>
                                            <span @class([
                                                'inline-block size-4 rounded-full bg-white transition-transform',
                                                'translate-x-4.5' => $user->is_active,
                                                'translate-x-0.5' => ! $user->is_active,
                                            ])></span>
                                        </span>
                                        <span @class([
                                            'text-emerald-700' => $user->is_active,
                                            'text-slate-600' => ! $user->is_active,
                                        ])>
                                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </button>
                                </form>

                                <span class="text-xs tabular-nums text-slate-500">
                                    Dibuat {{ $user->created_at?->translatedFormat('d M Y') ?? '-' }}
                                </span>
                            </div>

                            {{-- Baris 3: Aksi --}}
                            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                                <x-ui.button
                                    :href="route('admin.users.edit', $user)"
                                    variant="secondary"
                                    size="sm"
                                    class="min-h-10 pointer-coarse:min-h-11"
                                >
                                    <x-lucide-pencil class="size-3.5" aria-hidden="true" />
                                    <span>Edit</span>
                                </x-ui.button>

                                @if (! $isSelf)
                                    @if ($isLocked)
                                        <span
                                            class="inline-flex min-h-10 pointer-coarse:min-h-11 cursor-not-allowed select-none items-center justify-center gap-1 rounded-xl border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600"
                                            title="Terkunci: Akun memiliki riwayat transaksi atau aktivitas operasional. Nonaktifkan akun sebagai gantinya."
                                            aria-label="Akun {{ $user->name }} terkunci karena memiliki riwayat operasional"
                                        >
                                            <x-lucide-lock class="size-3.5 text-slate-500" aria-hidden="true" />
                                            <span>Terkunci</span>
                                        </span>
                                    @else
                                        <x-ui.button
                                            type="button"
                                            variant="danger-outline"
                                            size="sm"
                                            @click="openDeleteModal({{ $user->id }})"
                                            class="min-h-10 pointer-coarse:min-h-11"
                                        >
                                            <x-lucide-trash-2 class="size-3.5" aria-hidden="true" />
                                            <span>Hapus</span>
                                        </x-ui.button>
                                    @endif
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Paginasi --}}
                @if ($users->hasPages())
                    <div class="border-t border-slate-100 bg-slate-50/50 px-4 py-3.5 sm:px-5">
                        {{ $users->links() }}
                    </div>
                @endif
            @endif
        </div>

        {{-- Modal Konfirmasi Hapus Pengguna --}}
        <x-ui.modal
            show="deleteModalOpen"
            title="Hapus Akun Pengguna"
            description="Tindakan ini bersifat permanen dan tidak dapat dibatalkan."
            maxWidth="md"
        >
            <div class="space-y-3 text-sm text-slate-600">
                <p>
                    Apakah Anda yakin ingin menghapus akun
                    <span class="font-bold text-slate-900" x-text="deleteUser.name"></span>
                    dari sistem CUCI.IN?
                </p>
                <div class="rounded-xl border border-rose-200 bg-rose-50/70 p-3 text-xs text-rose-800">
                    Pengguna yang dihapus tidak akan bisa masuk kembali. Jika hanya ingin membekukan akses sementara, gunakan sakelar status nonaktif.
                </div>
            </div>

            <x-slot:footer>
                <x-ui.button
                    type="button"
                    variant="secondary"
                    @click="closeDeleteModal()"
                    class="w-full sm:w-auto"
                >
                    Batal
                </x-ui.button>

                <form
                    method="POST"
                    :action="deleteUser.url"
                    @submit="isDeleting = true"
                    class="w-full sm:w-auto"
                >
                    @csrf
                    @method('DELETE')
                    <x-ui.button
                        type="submit"
                        variant="danger"
                        x-bind:disabled="isDeleting"
                        class="w-full sm:w-auto"
                    >
                        <template x-if="isDeleting">
                            <x-lucide-loader-2 class="size-4 animate-spin" aria-hidden="true" />
                        </template>
                        <span x-text="isDeleting ? 'Menghapus...' : 'Ya, Hapus Akun'">Ya, Hapus Akun</span>
                    </x-ui.button>
                </form>
            </x-slot:footer>
        </x-ui.modal>
    </div>
</x-layouts::app>
