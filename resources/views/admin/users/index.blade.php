@php
    $hasFilters = $search !== '' || $roleFilter !== 'all' || $statusFilter !== 'all' || $sort !== null;
    $sortParams = ['sort' => $sort, 'dir' => $direction];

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

        {{-- Daftar Pengguna --}}
        <div class="@container overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <h2 id="users-table-heading" class="sr-only">Daftar Pengguna</h2>
            <div class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-3">
                <x-ui.tabs variant="segmented" aria-label="Filter peran pengguna" class="grid! w-full p-0.75! grid-cols-2 @xl:inline-flex! @xl:w-auto">
                    @foreach ($roleTabs as $key => $tab)
                        <x-ui.tab
                            :href="route('admin.users.index', array_filter(['role' => $key, 'status' => $statusFilter !== 'all' ? $statusFilter : null, 'q' => $search !== '' ? $search : null]) + $sortParams)"
                            :active="$roleFilter === $key"
                            :badge="$tab['count']"
                            class="min-h-8! pointer-coarse:min-h-11! w-full justify-center px-2! py-1! text-xs @xl:w-auto @xl:text-sm"
                        >
                            <span class="sm:hidden">{{ $tab['short'] }}</span>
                            <span class="hidden sm:inline">{{ $tab['label'] }}</span>
                        </x-ui.tab>
                    @endforeach
                </x-ui.tabs>

                <search class="min-w-0 flex-[1_1_23rem]">
                    <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col gap-2 @md:flex-row @md:items-center">
                        <input type="hidden" name="role" value="{{ $roleFilter }}">
                        @if ($sort !== null)
                            <input type="hidden" name="sort" value="{{ $sort }}">
                            <input type="hidden" name="dir" value="{{ $direction }}">
                        @endif

                        <select
                            name="status"
                            aria-label="Filter status keaktifan"
                            @change="$el.form.requestSubmit()"
                            class="h-10 pointer-coarse:h-11 w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50/70 px-3 text-sm text-slate-800 transition-colors hover:border-slate-300 hover:bg-white focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20 cursor-pointer @md:w-auto"
                        >
                            <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                            <option value="active" @selected($statusFilter === 'active')>Hanya Aktif</option>
                            <option value="inactive" @selected($statusFilter === 'inactive')>Hanya Nonaktif</option>
                        </select>

                        <div class="flex min-w-0 flex-1 items-center gap-2">
                            <div class="relative min-w-0 flex-1">
                                <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                                <input
                                    type="search"
                                    name="q"
                                    aria-label="Cari pengguna berdasarkan nama atau email"
                                    value="{{ $search }}"
                                    spellcheck="false"
                                    autocomplete="off"
                                    enterkeyhint="search"
                                    placeholder="Cari nama atau email..."
                                    class="h-10 pointer-coarse:h-11 w-full min-w-0 rounded-xl border border-slate-200 bg-slate-50/70 pl-9 {{ $search !== '' ? 'pr-11' : 'pr-3' }} text-sm text-slate-800 transition-colors placeholder:text-slate-500 hover:border-slate-300 hover:bg-white focus:border-brand-600 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500/20"
                                >
                                @if ($search !== '')
                                    <a
                                        href="{{ route('admin.users.index', array_filter(['role' => $roleFilter !== 'all' ? $roleFilter : null, 'status' => $statusFilter !== 'all' ? $statusFilter : null]) + $sortParams) }}"
                                        class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center rounded-r-xl text-slate-500 transition hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-brand-600"
                                        title="Hapus pencarian"
                                        aria-label="Hapus pencarian"
                                    >
                                        <x-lucide-x class="size-4" aria-hidden="true" />
                                    </a>
                                @endif
                            </div>
                            <x-ui.button type="submit" size="md" class="h-10! pointer-coarse:h-11! shrink-0 px-3.5!">
                                <x-lucide-search class="size-4 shrink-0" aria-hidden="true" />
                                <span>Cari</span>
                            </x-ui.button>
                            @if ($hasFilters)
                                <x-ui.button :href="route('admin.users.index')" variant="secondary" size="md" class="h-10! pointer-coarse:h-11! shrink-0 px-3!" title="Reset semua filter">
                                    <x-lucide-rotate-ccw class="size-4 shrink-0" aria-hidden="true" />
                                    <span class="sr-only @5xl:not-sr-only">Reset</span>
                                </x-ui.button>
                            @endif
                        </div>
                    </form>
                </search>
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
                                <x-ui.sort-header column="name" label="Pengguna" :sort="$sort" :direction="$direction" class="py-3.5 pl-5 pr-3" />
                                <x-ui.sort-header column="role" label="Peran" :sort="$sort" :direction="$direction" class="px-3 py-3.5" />
                                <x-ui.sort-header column="status" label="Status Keaktifan" :sort="$sort" :direction="$direction" class="px-3 py-3.5" />
                                <x-ui.sort-header column="created_at" label="Tanggal Dibuat" :sort="$sort" :direction="$direction" class="px-3 py-3.5" />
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
                                                    <x-ui.badge
                                                        tone="neutral"
                                                        size="sm"
                                                        title="Terkunci: Akun memiliki riwayat transaksi atau aktivitas operasional. Nonaktifkan akun sebagai gantinya."
                                                        aria-label="Akun {{ $user->name }} terkunci karena memiliki riwayat operasional"
                                                    >
                                                        <x-lucide-lock class="size-3" aria-hidden="true" />
                                                        <span>Terkunci</span>
                                                    </x-ui.badge>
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
                                        <x-ui.badge
                                            tone="neutral"
                                            size="sm"
                                            title="Terkunci: Akun memiliki riwayat transaksi atau aktivitas operasional. Nonaktifkan akun sebagai gantinya."
                                            aria-label="Akun {{ $user->name }} terkunci karena memiliki riwayat operasional"
                                        >
                                            <x-lucide-lock class="size-3" aria-hidden="true" />
                                            <span>Terkunci</span>
                                        </x-ui.badge>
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
