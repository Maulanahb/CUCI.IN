<?php

namespace App\Http\Controllers;

use App\Enums\TransactionStatus;
use App\Http\Requests\GuestPaymentProofRequest;
use App\Models\Transaction;
use App\Services\PublicTransactionLookup;
use App\Services\SubmitPaymentProof;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class TransactionLookupController extends Controller
{
    /**
     * Tampilkan halaman pelacakan transaksi publik untuk customer atau guest.
     */
    public function index(Request $request, PublicTransactionLookup $lookup): View
    {
        $rawQueryString = rawurldecode((string) $request->server('QUERY_STRING', ''));
        $rawToken = $request->query('t');
        $rawCode = $request->query('code');
        $rawPhoneLast4 = $request->query('phone_last_4');

        $result = $lookup->resolveForWeb(
            rawToken: is_string($rawToken) ? $rawToken : null,
            rawCode: is_string($rawCode) ? $rawCode : null,
            rawPhoneLast4: is_string($rawPhoneLast4) ? $rawPhoneLast4 : null,
            user: $request->user(),
            hasRawNullByte: $lookup->containsNullByte($rawQueryString),
        );

        $transaction = $result['transaction'];
        $maskedCustomerName = 'Pelanggan Umum';

        $paymentSummary = [
            'total_paid' => 0.0,
            'remaining_amount' => 0.0,
            'status' => 'Belum Bayar',
            'latest_payment' => null,
            'latest_rejected_payment' => null,
        ];

        if ($transaction !== null) {
            $totalPaid = $transaction->total_paid;
            $remainingAmount = $transaction->remaining_amount;
            $pendingAmount = $transaction->pending_verification_amount;
            $submittableAmount = $transaction->submittable_amount;
            $paymentStatus = $transaction->payment_status;

            $latestVerificationPayment = $transaction->payments
                ->filter(fn ($p) => in_array($p->verification_status, ['Menunggu Verifikasi', 'Terverifikasi', 'Ditolak'], true))
                ->sortByDesc('id')
                ->first();

            $latestRejectedPayment = ($transaction->status !== TransactionStatus::Dibatalkan
                && $submittableAmount > 0
                && $pendingAmount <= 0
                && $latestVerificationPayment?->verification_status === 'Ditolak'
                && filled($latestVerificationPayment->verification_notes))
                ? $latestVerificationPayment
                : null;

            $paymentSummary = [
                'total_paid' => $totalPaid,
                'remaining_amount' => $remainingAmount,
                'pending_amount' => $pendingAmount,
                'submittable_amount' => $submittableAmount,
                'status' => $paymentStatus,
                'latest_payment' => $transaction->payments
                    ->filter(fn ($p) => $p->verification_status === 'Terverifikasi' || $p->method === 'Tunai')
                    ->last(),
                'latest_rejected_payment' => $latestRejectedPayment,
            ];

            if ($transaction->customer?->name) {
                $maskedCustomerName = collect(preg_split('/\s+/', trim($transaction->customer->name)))
                    ->filter()
                    ->map(fn (string $part): string => mb_substr($part, 0, 1).'***')
                    ->implode(' ');
            }
        }

        return view('lookup.index', [
            'code' => $result['display_code'],
            'token' => $result['token'],
            'phoneLast4' => $result['phone_last_4'],
            'searched' => $result['searched'],
            'requiresPhoneVerification' => $result['requires_phone_verification'],
            'transaction' => $transaction,
            'paymentSummary' => $paymentSummary,
            'maskedCustomerName' => $maskedCustomerName,
        ]);
    }

    /**
     * Menerima unggahan bukti transfer/QRIS dari pelanggan umum (guest) via Cek Resi.
     *
     * @throws ValidationException
     */
    public function storePaymentProof(GuestPaymentProofRequest $request, PublicTransactionLookup $lookup): RedirectResponse
    {
        $validated = $request->validated();
        $rawCode = (string) $request->input('transaction_code', '');
        $transactionCode = trim((string) $validated['transaction_code']);

        // BUG-38 (Probe 4): gunakan satu pesan error generik identik untuk kode tidak ada,
        // format tidak valid, atau 4 digit HP salah agar tidak menjadi existence oracle.
        $genericVerificationError = [
            'phone_last_4' => ['Nomor nota atau 4 digit terakhir nomor telepon tidak sesuai.'],
        ];

        if ($lookup->containsNullByte($rawCode) || ! $lookup->isValidTransactionCode($transactionCode)) {
            throw ValidationException::withMessages($genericVerificationError);
        }

        $transaction = Transaction::query()
            ->with(['customer', 'payments'])
            ->where('transaction_code', $transactionCode)
            ->first();

        // 1. Verifikasi keberadaan nota dan 4 digit terakhir nomor telepon secara constant-time
        if ($transaction === null || ! $lookup->matchesCustomerPhoneLast4($transaction, (string) $validated['phone_last_4'])) {
            throw ValidationException::withMessages($genericVerificationError);
        }

        // 2. Delegasikan ke service SubmitPaymentProof
        try {
            $effectiveUserId = (int) ($transaction->customer?->user_id ?? $transaction->created_by);

            $payment = SubmitPaymentProof::execute(
                transaction: $transaction,
                amount: (float) $validated['amount'],
                method: (string) $validated['method'],
                proofFile: $request->file('proof_file'),
                userId: $effectiveUserId,
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'amount' => [$e->getMessage()],
            ]);
        }

        $formattedAmount = number_format((float) $payment->amount, 0, ',', '.');

        return redirect()
            ->route('transactions.lookup', ['t' => $transaction->public_token])
            ->with('payment_proof_success', "Bukti transfer sebesar Rp {$formattedAmount} berhasil dikirim! Kasir kami akan segera memverifikasinya.");
    }
}
