<?php

use App\Models\Payment;
use App\Services\VerifyPayment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tutup bukti pembayaran Menunggu Verifikasi yang tersisa pada nota transaksi yang sudah lunas.
     */
    public function up(): void
    {
        $now = now();

        DB::transaction(function () use ($now): void {
            $transactionIds = DB::table('payments')
                ->where('verification_status', Payment::PENDING_STATUS)
                ->distinct()
                ->pluck('transaction_id');

            foreach ($transactionIds as $transactionId) {
                $transaction = DB::table('transactions')
                    ->select(['id', 'total_amount', 'status'])
                    ->where('id', $transactionId)
                    ->first();

                if (! $transaction || $transaction->status === 'Dibatalkan') {
                    continue;
                }

                $paidTotal = (float) DB::table('payments')
                    ->where('transaction_id', $transactionId)
                    ->whereIn('verification_status', Payment::PAID_STATUSES)
                    ->sum('amount');

                if ($paidTotal >= (float) $transaction->total_amount) {
                    DB::table('payments')
                        ->where('transaction_id', $transactionId)
                        ->where('verification_status', Payment::PENDING_STATUS)
                        ->update([
                            'verification_status' => VerifyPayment::REJECT,
                            'verification_notes' => 'Ditutup otomatis melalui rekonsiliasi data karena nota telah lunas.',
                            'verified_at' => $now,
                            'updated_at' => $now,
                        ]);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rekonsiliasi data bersifat satu arah dan tidak perlu dibatalkan.
    }
};
