<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreComplaintRequest;
use App\Jobs\CompressComplaintPhoto;
use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ComplaintCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    /**
     * Tampilkan riwayat pengaduan milik pelanggan yang sedang login.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = auth()->user();
        /** @var Customer|null $customer */
        $customer = $user->customer;

        if (! $customer) {
            $stats = [
                'total_count' => 0,
                'pending_count' => 0,
                'in_progress_count' => 0,
                'resolved_count' => 0,
            ];

            return view('customer.complaints.index', [
                'complaints' => new LengthAwarePaginator([], 0, 8),
                'stats' => $stats,
                'customer' => null,
            ]);
        }

        // Ambil query pengaduan milik customer
        $baseQuery = Complaint::query()
            ->whereHas('transaction', function ($q) use ($customer) {
                $q->where('customer_id', $customer->id);
            });

        // Ambil data untuk statistik keseluruhan customer
        $allCustomerComplaints = (clone $baseQuery)->get();
        $stats = [
            'total_count' => $allCustomerComplaints->count(),
            'pending_count' => $allCustomerComplaints->where('status', 'Menunggu')->count(),
            'in_progress_count' => $allCustomerComplaints->where('status', 'Diproses')->count(),
            'resolved_count' => $allCustomerComplaints->where('status', 'Selesai')->count(),
        ];

        // Filter status
        $query = $baseQuery
            ->with(['transaction.details.service', 'handler'])
            ->latest('id');

        if ($status = $request->query('status')) {
            if (in_array($status, ['Menunggu', 'Diproses', 'Selesai'], true)) {
                $query->where('status', $status);
            }
        }

        // Filter pencarian
        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('complaint_code', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhereHas('transaction', function ($tq) use ($search) {
                        $tq->where('transaction_code', 'like', "%{$search}%");
                    });
            });
        }

        $complaints = $query->paginate(8)->withQueryString();

        return view('customer.complaints.index', [
            'complaints' => $complaints,
            'stats' => $stats,
            'customer' => $customer,
        ]);
    }

    /**
     * Tampilkan formulir pengajuan pengaduan baru.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Complaint::class);

        /** @var User $user */
        $user = auth()->user();
        /** @var Customer|null $customer */
        $customer = $user->customer;

        $eligibleTransactions = collect();
        $selectedTransaction = null;
        $preselectedCode = trim((string) $request->query('transaction_code'));

        if ($customer) {
            // Ambil transaksi milik customer yang bukan dibatalkan
            $allTransactions = $customer->transactions()
                ->with(['details.service', 'complaints'])
                ->where('status', '!=', 'Dibatalkan')
                ->latest('id')
                ->get();

            // Saring transaksi yang belum pernah diajukan pengaduan (1 transaksi maksimal 1 komplain)
            $eligibleTransactions = $allTransactions->filter(function (Transaction $trx): bool {
                return $trx->complaints->isEmpty();
            });

            if ($preselectedCode !== '') {
                $selectedTransaction = $eligibleTransactions->firstWhere('transaction_code', $preselectedCode);
            }
        }

        return view('customer.complaints.create', [
            'eligibleTransactions' => $eligibleTransactions,
            'selectedTransaction' => $selectedTransaction,
            'preselectedCode' => $preselectedCode,
        ]);
    }

    /**
     * Simpan pengaduan baru yang diajukan pelanggan.
     */
    public function store(StoreComplaintRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $photoFile = $request->file('photo');
        $photoPath = null;

        try {
            $complaint = DB::transaction(function () use ($validated, $photoFile, &$photoPath): Complaint {
                // Kunci baris transaksi untuk mencegah race condition double-submit pengaduan bersamaan
                $lockedTransaction = Transaction::whereKey($validated['transaction_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if (Complaint::where('transaction_id', $lockedTransaction->id)->exists()) {
                    throw ValidationException::withMessages([
                        'transaction_id' => ['Nota transaksi ini sudah pernah diajukan pengaduan.'],
                    ]);
                }

                if ($photoFile !== null) {
                    $photoPath = $photoFile->store(Complaint::PHOTO_DIRECTORY, Complaint::PHOTO_DISK);
                }

                return Complaint::create([
                    'complaint_code' => ComplaintCodeGenerator::generate(),
                    'transaction_id' => $lockedTransaction->id,
                    'subject' => $validated['subject'],
                    'description' => $validated['description'],
                    'photo_path' => $photoPath,
                    'status' => 'Menunggu',
                    'deadline_at' => now()->addDays(2),
                ]);
            });
        } catch (\Throwable $e) {
            if ($photoPath !== null) {
                Storage::disk(Complaint::PHOTO_DISK)->delete($photoPath);
            }

            throw $e;
        }

        if ($photoPath) {
            CompressComplaintPhoto::dispatch($complaint->id)->afterCommit();
        }

        return redirect()
            ->route('customer.complaints.show', $complaint)
            ->with('status', 'Pengaduan dengan nomor '.$complaint->complaint_code.' berhasil dikirim. Staf kami akan segera menindaklanjuti.');
    }

    /**
     * Tampilkan rincian pengaduan beserta status penanganan & tanggapan petugas.
     */
    public function show(Complaint $complaint): View
    {
        Gate::authorize('view', $complaint);

        $complaint->load([
            'transaction.details.service',
            'transaction.payments',
            'handler',
        ]);

        return view('customer.complaints.show', [
            'complaint' => $complaint,
        ]);
    }

    /**
     * Sajikan berkas foto komplain dengan otorisasi Gate::authorize('view', $complaint).
     * Mencegah kebocoran privasi foto komplain (Anti-IDOR).
     */
    public function photo(Complaint $complaint): Response
    {
        Gate::authorize('view', $complaint);

        if (! $complaint->photo_path) {
            abort(404, 'Berkas foto pengaduan tidak ditemukan.');
        }

        $disk = Complaint::PHOTO_DISK;
        if (! Storage::disk($disk)->exists($complaint->photo_path)) {
            // Fallback transisional untuk berkas foto yang diunggah sebelum migrasi disk privat
            if (Storage::disk('public')->exists($complaint->photo_path)) {
                $disk = 'public';
            } else {
                abort(404, 'Berkas foto pengaduan tidak ditemukan.');
            }
        }

        $filename = basename($complaint->photo_path);
        $file = Storage::disk($disk)->get($complaint->photo_path);
        $mimeType = Storage::disk($disk)->mimeType($complaint->photo_path) ?: 'application/octet-stream';

        return response($file, 200, [
            'Content-Type' => $mimeType,
            'Content-Length' => (string) strlen($file),
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
