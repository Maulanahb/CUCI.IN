<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Tampilkan daftar seluruh pengguna dengan filter peran, status, dan pencarian.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $roleFilter = (string) $request->input('role', 'all');
        $statusFilter = (string) $request->input('status', 'all');

        $query = User::query()
            ->withExists([
                'createdPayments',
                'verifiedPayments',
                'laundryStatusHistories',
                'handledComplaints',
                'customer as has_customer_transactions' => fn (Builder $q) => $q->whereHas('transactions'),
            ]);

        // Pencarian Nama atau Email
        if ($search !== '') {
            $searchLower = mb_strtolower($search);
            $query->where(function (Builder $q) use ($searchLower) {
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$searchLower}%"])
                    ->orWhereRaw('LOWER(email) LIKE ?', ["%{$searchLower}%"]);
            });
        }

        // Filter Peran
        if ($roleFilter !== 'all' && in_array($roleFilter, ['admin', 'staff', 'customer'], true)) {
            $query->where('role', $roleFilter);
        }

        // Filter Status Aktif
        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $sort = $request->query('sort');
        $direction = $request->query('dir');
        $columns = [
            'name' => 'name',
            'role' => 'role',
            'status' => 'is_active',
            'created_at' => 'created_at',
        ];

        if (is_string($sort) && isset($columns[$sort]) && in_array($direction, ['asc', 'desc'], true)) {
            $query->orderBy($columns[$sort], $direction);
        } else {
            $sort = null;
            $direction = null;
        }

        $users = $query->latest('id')->paginate(10)->withQueryString();

        // Statistik ringkas untuk tab filter
        $counts = [
            'all' => User::count(),
            'admin' => User::where('role', 'admin')->count(),
            'staff' => User::where('role', 'staff')->count(),
            'customer' => User::where('role', 'customer')->count(),
            'active' => User::where('is_active', true)->count(),
            'inactive' => User::where('is_active', false)->count(),
        ];

        return view('admin.users.index', compact(
            'users',
            'sort',
            'direction',
            'counts',
            'search',
            'roleFilter',
            'statusFilter'
        ));
    }

    /**
     * Tampilkan formulir penambahan akun pengguna baru.
     */
    public function create(): View
    {
        return view('admin.users.create');
    }

    /**
     * Simpan akun pengguna baru ke basis data.
     */
    public function store(UserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active'),
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengguna baru berhasil ditambahkan.');
    }

    /**
     * Tampilkan formulir edit akun pengguna.
     */
    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Perbarui data akun pengguna yang sudah ada.
     */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $validated = $request->validated();

        // Proteksi self-account: Admin tidak boleh mencabut role admin atau menonaktifkan diri sendiri
        if ($user->id === auth()->id()) {
            if ($validated['role'] !== 'admin') {
                return back()->withInput()->withErrors([
                    'role' => 'Aksi ditolak: Anda tidak dapat mengubah peran akun administrator Anda sendiri.',
                ]);
            }

            if (! $request->boolean('is_active')) {
                return back()->withInput()->withErrors([
                    'is_active' => 'Aksi ditolak: Anda tidak dapat menonaktifkan akun sendiri.',
                ]);
            }
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active'),
        ];

        // Jika password diisi, perbarui kata sandi baru
        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        DB::transaction(function () use ($user, $payload): void {
            $user->update($payload);
            if (! $user->is_active) {
                $this->revokeActiveSessions($user);
            }
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Sakelar cepat aktivasi atau deaktivasi status pengguna.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        // Proteksi mutlak: Admin tidak boleh menonaktifkan dirinya sendiri
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Aksi ditolak: Anda tidak dapat menonaktifkan akun administrator Anda sendiri.');
        }

        DB::transaction(function () use ($user): void {
            $user->update(['is_active' => ! $user->is_active]);
            if (! $user->is_active) {
                $this->revokeActiveSessions($user);
            }
        });

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Status akun {$user->name} berhasil {$statusText}.");
    }

    /**
     * Hapus akun pengguna secara permanen jika belum memiliki riwayat operasional.
     */
    public function destroy(User $user): RedirectResponse
    {
        // Proteksi mutlak: Admin tidak boleh menghapus akun sendiri
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Aksi ditolak: Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $userName = $user->name;
        $lockedMessage = "Akun pengguna {$userName} tidak dapat dihapus karena masih memiliki riwayat transaksi atau aktivitas operasional. Gunakan sakelar status nonaktif sebagai gantinya.";

        if ($user->hasOperationalHistory()) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', $lockedMessage);
        }

        try {
            DB::transaction(function () use ($user): void {
                // Hapus profil pelanggan tanpa transaksi agar tidak terblokir FK restrictOnDelete.
                $user->customer()->whereDoesntHave('transactions')->delete();
                $this->revokeActiveSessions($user);
                $user->delete();
            });
        } catch (QueryException) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', $lockedMessage);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun pengguna {$userName} berhasil dihapus dari sistem.");
    }

    private function revokeActiveSessions(User $user): void
    {
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $user->tokens()->delete();
    }
}
