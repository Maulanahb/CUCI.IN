<?php

namespace App\Http\Controllers\Customer;

use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class TransactionController extends Controller
{
    /**
     * Tampilkan riwayat transaksi milik pelanggan yang sedang login.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = auth()->user();
        /** @var Customer|null $customer */
        $customer = $user->customer;

        if (! $customer) {
            $stats = [
                'total_transactions' => 0,
                'active_orders' => 0,
                'in_progress_count' => 0,
                'ready_count' => 0,
                'unpaid_amount' => 0.0,
                'unpaid_count' => 0,
                'total_spent' => 0.0,
            ];

            return view('customer.transactions.index', [
                'customer' => null,
                'paginatedTransactions' => new LengthAwarePaginator([], 0, 8),
                'selectedTransaction' => null,
                'stats' => $stats,
            ]);
        }

        // Ambil seluruh transaksi customer untuk kalkulasi statistik ringkasan
        $allTransactions = $customer->transactions()
            ->with(['payments', 'details.service', 'statusHistories.changedBy'])
            ->latest('id')
            ->get();

        // 1. Total Transaksi
        $totalTransactions = $allTransactions->count();

        // 2. Cucian Berjalan (Status Diterima, Diproses, Selesai)
        $activeOrders = $allTransactions->filter(function (Transaction $trx): bool {
            $status = $trx->status instanceof TransactionStatus ? $trx->status->value : (string) $trx->status;

            return in_array($status, ['Diterima', 'Diproses', 'Selesai'], true);
        })->count();

        $inProgressCount = $allTransactions->filter(function (Transaction $trx): bool {
            $status = $trx->status instanceof TransactionStatus ? $trx->status->value : (string) $trx->status;

            return in_array($status, ['Diterima', 'Diproses'], true);
        })->count();

        $readyCount = $allTransactions->filter(function (Transaction $trx): bool {
            $status = $trx->status instanceof TransactionStatus ? $trx->status->value : (string) $trx->status;

            return $status === 'Selesai';
        })->count();

        // 3. Menunggu Pelunasan
        $unpaidAmount = 0.0;
        $unpaidCount = 0;
        foreach ($allTransactions as $trx) {
            $status = $trx->status instanceof TransactionStatus ? $trx->status->value : (string) $trx->status;
            if ($status === 'Dibatalkan') {
                continue;
            }

            $paid = $trx->total_paid;
            $remaining = max(0.0, (float) $trx->total_amount - $paid);
            if ($remaining > 0) {
                $unpaidAmount += $remaining;
                $unpaidCount++;
            }
        }

        // 4. Total Pengeluaran (Akumulasi nilai transaksi yang tidak dibatalkan)
        $totalSpent = (float) $allTransactions->filter(function (Transaction $trx): bool {
            $status = $trx->status instanceof TransactionStatus ? $trx->status->value : (string) $trx->status;

            return $status !== 'Dibatalkan';
        })->sum('total_amount');

        $stats = [
            'total_transactions' => $totalTransactions,
            'active_orders' => $activeOrders,
            'in_progress_count' => $inProgressCount,
            'ready_count' => $readyCount,
            'unpaid_amount' => $unpaidAmount,
            'unpaid_count' => $unpaidCount,
            'total_spent' => $totalSpent,
        ];

        // Query daftar transaksi dengan filter
        $query = $customer->transactions()
            ->with(['payments', 'details.service', 'statusHistories.changedBy'])
            ->latest('id');

        // Filter kata kunci (kode transaksi atau nama layanan)
        if ($search = trim((string) $request->query('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', "%{$search}%")
                    ->orWhereHas('details.service', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter status cucian
        if ($statusCucian = $request->query('status_cucian')) {
            if (in_array($statusCucian, ['Diterima', 'Diproses', 'Selesai', 'Diambil', 'Dibatalkan'], true)) {
                $query->where('status', $statusCucian);
            }
        }

        // Filter status pembayaran
        if ($statusPembayaran = $request->query('status_pembayaran')) {
            $paidSql = 'COALESCE((SELECT SUM(amount) FROM payments WHERE payments.transaction_id = transactions.id AND payments.verification_status IN (?, ?)), 0)';

            if ($statusPembayaran === 'Lunas') {
                $query->where('status', '!=', TransactionStatus::Dibatalkan->value)
                    ->whereRaw("{$paidSql} >= transactions.total_amount", Payment::PAID_STATUSES);
            } elseif ($statusPembayaran === 'Belum Lunas') {
                $query->where('status', '!=', TransactionStatus::Dibatalkan->value)
                    ->whereRaw("{$paidSql} < transactions.total_amount", Payment::PAID_STATUSES);
            } elseif ($statusPembayaran === 'Perlu Refund') {
                $query->where('status', TransactionStatus::Dibatalkan->value)
                    ->whereRaw("{$paidSql} > 0", Payment::PAID_STATUSES);
            } elseif ($statusPembayaran === 'Dibatalkan') {
                $query->where('status', TransactionStatus::Dibatalkan->value)
                    ->whereRaw("{$paidSql} = 0", Payment::PAID_STATUSES);
            }
        }

        /** @var LengthAwarePaginator $paginatedTransactions */
        $paginatedTransactions = $query->paginate(8)->withQueryString();

        // Tentukan transaksi yang ditampilkan di pop-up rincian dokumen (hanya jika ada permintaan selected)
        $selectedCode = $request->query('selected');
        $selectedTransaction = null;

        if ($selectedCode) {
            $selectedTransaction = $allTransactions->firstWhere('transaction_code', $selectedCode);
        }

        return view('customer.transactions.index', [
            'customer' => $customer,
            'paginatedTransactions' => $paginatedTransactions,
            'selectedTransaction' => $selectedTransaction,
            'stats' => $stats,
        ]);
    }
}
