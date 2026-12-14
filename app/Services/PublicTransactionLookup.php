<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class PublicTransactionLookup
{
    /**
     * Periksa apakah input mengandung karakter NUL byte (\0) yang dapat memotong query libpq/pdo_pgsql.
     */
    public function containsNullByte(string $value): bool
    {
        return str_contains($value, "\0");
    }

    /**
     * Validasi format ketat public_token acak (16-32 karakter alfanumerik ASCII tanpa tanda hubung).
     */
    public function isValidPublicToken(string $value): bool
    {
        if ($this->containsNullByte($value)) {
            return false;
        }

        return preg_match('/^[A-Za-z0-9]{16,32}$/', $value) === 1;
    }

    /**
     * Validasi format ketat kode nota (mis. TRX-0001, TRX-10000, TRK-20261102-001).
     */
    public function isValidTransactionCode(string $value): bool
    {
        if ($this->containsNullByte($value)) {
            return false;
        }

        return preg_match('/^[A-Za-z0-9]{2,10}-[A-Za-z0-9-]{1,25}$/', $value) === 1
            && strlen($value) <= 30;
    }

    /**
     * Validasi format tepat 4 digit angka untuk verifikasi ujung nomor HP pelanggan.
     */
    public function isValidPhoneLast4(string $value): bool
    {
        if ($this->containsNullByte($value)) {
            return false;
        }

        return preg_match('/^\d{4}$/', $value) === 1;
    }

    /**
     * Bandingkan 4 digit terakhir nomor HP pelanggan secara constant-time.
     */
    public function matchesCustomerPhoneLast4(Transaction $transaction, string $phoneLast4): bool
    {
        if (! $this->isValidPhoneLast4($phoneLast4)) {
            return false;
        }

        $digits = preg_replace('/\D/', '', (string) ($transaction->customer?->phone ?? ''));

        if (! is_string($digits) || strlen($digits) < 4) {
            return false;
        }

        return hash_equals(substr($digits, -4), $phoneLast4);
    }

    /**
     * Tentukan apakah user terautentikasi boleh mengakses transaksi tanpa memasukkan 4 digit HP.
     */
    public function canBypassPhoneVerification(?User $user, ?Transaction $transaction = null): bool
    {
        if ($user === null) {
            return false;
        }

        if (in_array($user->role, ['admin', 'staff'], true)) {
            return true;
        }

        if ($transaction !== null && $user->role === 'customer' && $user->customer !== null) {
            return (int) $transaction->customer_id === (int) $user->customer->id;
        }

        return false;
    }

    /**
     * Selesaikan pencarian nota publik untuk halaman web /lookup dengan proteksi anti-enumerasi Hybrid.
     *
     * @return array{
     *     transaction: ?Transaction,
     *     searched: bool,
     *     requires_phone_verification: bool,
     *     display_code: string,
     *     token: string,
     *     phone_last_4: string
     * }
     */
    public function resolveForWeb(?string $rawToken, ?string $rawCode, ?string $rawPhoneLast4, ?User $user, bool $hasRawNullByte = false): array
    {
        $rawTokenStr = (string) ($rawToken ?? '');
        $rawCodeStr = (string) ($rawCode ?? '');
        $rawPhoneStr = (string) ($rawPhoneLast4 ?? '');

        $token = trim(str_replace("\0", '', $rawTokenStr));
        $code = trim(str_replace("\0", '', $rawCodeStr));
        $phoneLast4 = trim(str_replace("\0", '', $rawPhoneStr));

        if ($hasRawNullByte) {
            return [
                'transaction' => null,
                'searched' => true,
                'requires_phone_verification' => false,
                'display_code' => $code !== '' ? $code : 'tautan ini',
                'token' => '',
                'phone_last_4' => '',
            ];
        }

        // 1. Jalur akses instan melalui public_token (QR struk / tautan WA / recent chip)
        if ($rawTokenStr !== '') {
            if ($this->containsNullByte($rawTokenStr) || ! $this->isValidPublicToken($token)) {
                return [
                    'transaction' => null,
                    'searched' => true,
                    'requires_phone_verification' => false,
                    'display_code' => $code !== '' ? $code : 'tautan ini',
                    'token' => '',
                    'phone_last_4' => '',
                ];
            }

            $transaction = $this->webQuery()
                ->where('public_token', $token)
                ->first();

            return [
                'transaction' => $transaction,
                'searched' => true,
                'requires_phone_verification' => false,
                'display_code' => $transaction?->transaction_code ?? ($code !== '' ? $code : 'tautan ini'),
                'token' => $transaction ? $token : '',
                'phone_last_4' => '',
            ];
        }

        // 2. Belum ada pencarian
        if ($rawCodeStr === '') {
            return [
                'transaction' => null,
                'searched' => false,
                'requires_phone_verification' => false,
                'display_code' => '',
                'token' => '',
                'phone_last_4' => $phoneLast4,
            ];
        }

        // 3. Tolak NUL byte atau format kode tidak valid sebelum menyentuh database (LOW-2)
        if ($this->containsNullByte($rawCodeStr) || ! $this->isValidTransactionCode($code)) {
            return [
                'transaction' => null,
                'searched' => true,
                'requires_phone_verification' => false,
                'display_code' => $code,
                'token' => '',
                'phone_last_4' => $phoneLast4,
            ];
        }

        $normalizedCode = mb_strtoupper($code);

        // 4. Staf / Admin login bebas mencari nota berdasarkan kode langsung
        if ($this->canBypassPhoneVerification($user)) {
            $transaction = $this->webQuery()
                ->whereRaw('UPPER(transaction_code) = ?', [$normalizedCode])
                ->first();

            return [
                'transaction' => $transaction,
                'searched' => true,
                'requires_phone_verification' => false,
                'display_code' => $code,
                'token' => $transaction?->public_token ?? '',
                'phone_last_4' => $phoneLast4,
            ];
        }

        // 5. Pelanggan login yang mencari tanpa phone_last_4: cek nota miliknya sendiri saja (zero oracle nota orang lain)
        if ($rawPhoneStr === '') {
            if ($user !== null && $user->role === 'customer' && $user->customer !== null) {
                $ownedTransaction = $this->webQuery()
                    ->where('customer_id', $user->customer->id)
                    ->whereRaw('UPPER(transaction_code) = ?', [$normalizedCode])
                    ->first();

                if ($ownedTransaction !== null) {
                    return [
                        'transaction' => $ownedTransaction,
                        'searched' => true,
                        'requires_phone_verification' => false,
                        'display_code' => $code,
                        'token' => $ownedTransaction->public_token,
                        'phone_last_4' => '',
                    ];
                }
            }

            // Tanpa query keberadaan global: minta 4 digit HP (zero existence oracle)
            return [
                'transaction' => null,
                'searched' => false,
                'requires_phone_verification' => true,
                'display_code' => $code,
                'token' => '',
                'phone_last_4' => '',
            ];
        }

        // 6. Pencarian tamu / non-pemilik dengan kode + 4 digit HP
        if ($this->containsNullByte($rawPhoneStr) || ! $this->isValidPhoneLast4($phoneLast4)) {
            return [
                'transaction' => null,
                'searched' => true,
                'requires_phone_verification' => false,
                'display_code' => $code,
                'token' => '',
                'phone_last_4' => $phoneLast4,
            ];
        }

        $candidate = $this->webQuery()
            ->whereRaw('UPPER(transaction_code) = ?', [$normalizedCode])
            ->first();

        if ($candidate !== null && $this->matchesCustomerPhoneLast4($candidate, $phoneLast4)) {
            return [
                'transaction' => $candidate,
                'searched' => true,
                'requires_phone_verification' => false,
                'display_code' => $code,
                'token' => $candidate->public_token,
                'phone_last_4' => $phoneLast4,
            ];
        }

        return [
            'transaction' => null,
            'searched' => true,
            'requires_phone_verification' => false,
            'display_code' => $code,
            'token' => '',
            'phone_last_4' => $phoneLast4,
        ];
    }

    /**
     * Selesaikan pencarian nota publik untuk endpoint REST API GET /api/v1/track/{identifier}.
     */
    public function resolveForApi(string $rawIdentifier, ?string $rawPhoneLast4, ?User $user, bool $hasRawNullByte = false): ?Transaction
    {
        if ($hasRawNullByte || $this->containsNullByte($rawIdentifier)) {
            return null;
        }

        $identifier = trim($rawIdentifier);

        if ($identifier === '') {
            return null;
        }

        // 1. Akses instan via public_token (24 char alfanumerik)
        if ($this->isValidPublicToken($identifier)) {
            return $this->apiQuery()
                ->where('public_token', $identifier)
                ->first();
        }

        // 2. Akses via kode transaksi (wajib format valid, tanpa NUL byte)
        if (! $this->isValidTransactionCode($identifier)) {
            return null;
        }

        $normalizedCode = mb_strtoupper($identifier);

        // Staf / Admin terautentikasi via Sanctum boleh langsung memakai kode nota
        if ($this->canBypassPhoneVerification($user)) {
            return $this->apiQuery()
                ->whereRaw('UPPER(transaction_code) = ?', [$normalizedCode])
                ->first();
        }

        // Customer terautentikasi via Sanctum boleh langsung mengakses nota miliknya sendiri
        if ($user !== null && $user->role === 'customer' && $user->customer !== null && ($rawPhoneLast4 === null || trim($rawPhoneLast4) === '')) {
            return $this->apiQuery()
                ->where('customer_id', $user->customer->id)
                ->whereRaw('UPPER(transaction_code) = ?', [$normalizedCode])
                ->first();
        }

        // Tamu / non-pemilik wajib menyertakan phone_last_4 yang cocok
        $phoneStr = (string) ($rawPhoneLast4 ?? '');
        $phoneLast4 = trim($phoneStr);

        if ($phoneStr === '' || $this->containsNullByte($phoneStr) || ! $this->isValidPhoneLast4($phoneLast4)) {
            return null;
        }

        $candidate = $this->apiQuery()
            ->whereRaw('UPPER(transaction_code) = ?', [$normalizedCode])
            ->first();

        if ($candidate !== null && $this->matchesCustomerPhoneLast4($candidate, $phoneLast4)) {
            return $candidate;
        }

        return null;
    }

    /**
     * @return Builder<Transaction>
     */
    protected function webQuery(): Builder
    {
        return Transaction::query()->with([
            'customer',
            'details.service',
            'payments',
            'statusHistories.changedBy',
            'complaints',
        ]);
    }

    /**
     * @return Builder<Transaction>
     */
    protected function apiQuery(): Builder
    {
        return Transaction::query()->with([
            'customer',
            'details.service',
            'payments' => fn ($query) => $query->latest('id'),
        ]);
    }
}
