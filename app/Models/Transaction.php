<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use App\Services\TransactionCodeGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Transaction extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'customer_id',
        'created_by',
        'transaction_code',
        'public_token',
        'total_amount',
        'status',
        'estimated_completed_at',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => TransactionStatus::Diterima,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'estimated_completed_at' => 'datetime',
            'status' => TransactionStatus::class,
        ];
    }

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction): void {
            if (empty($transaction->transaction_code)) {
                $transaction->transaction_code = TransactionCodeGenerator::generate();
            }

            if (empty($transaction->public_token)) {
                $transaction->public_token = self::generateUniquePublicToken();
            }
        });
    }

    /**
     * Hasilkan token acak kriptografis 24 karakter unik untuk pelacakan publik anti-enumerasi.
     */
    public static function generateUniquePublicToken(): string
    {
        do {
            $token = Str::random(24);
        } while (self::query()->where('public_token', $token)->exists());

        return $token;
    }

    /**
     * URL pelacakan publik berbasis public_token untuk QR struk thermal & tautan WhatsApp.
     */
    public function getPublicLookupUrlAttribute(): string
    {
        return route('transactions.lookup', ['t' => $this->public_token]);
    }

    /**
     * Relasi ke Customer (many-to-one).
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Relasi ke User pembuat transaksi (many-to-one).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Alias relasi ke creator (User).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke TransactionDetail (one-to-many).
     */
    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class, 'transaction_id');
    }

    /**
     * Alias relasi ke transaction details.
     */
    public function transactionDetails(): HasMany
    {
        return $this->details();
    }

    /**
     * Relasi ke Payment (one-to-many).
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'transaction_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(LaundryStatusHistory::class, 'transaction_id');
    }

    /**
     * Relasi ke Complaint (one-to-many).
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'transaction_id');
    }

    /**
     * Hitung total pembayaran yang valid (tidak ditolak).
     */
    public function getTotalPaidAttribute(): float
    {
        $validPayments = $this->relationLoaded('payments')
            ? $this->payments->filter(fn (Payment $p): bool => in_array($p->verification_status, Payment::PAID_STATUSES, true))
            : $this->payments()->paid()->get();

        return (float) $validPayments->sum('amount');
    }

    /**
     * Cek apakah transaksi berstatus Dibatalkan.
     */
    public function isCancelled(): bool
    {
        $status = $this->status instanceof TransactionStatus
            ? $this->status
            : TransactionStatus::tryFrom((string) $this->status);

        return $status === TransactionStatus::Dibatalkan;
    }

    /**
     * Hitung sisa tagihan yang belum dibayar.
     */
    public function getRemainingAmountAttribute(): float
    {
        if ($this->isCancelled()) {
            return 0.0;
        }

        return max(0.0, (float) $this->total_amount - $this->total_paid);
    }

    /**
     * Hitung nominal bukti pembayaran yang masih menunggu verifikasi kasir.
     */
    public function getPendingVerificationAmountAttribute(): float
    {
        $pendingPayments = $this->relationLoaded('payments')
            ? $this->payments->filter(fn (Payment $p): bool => $p->verification_status === Payment::PENDING_STATUS)
            : $this->payments()->pendingVerification()->get();

        return (float) $pendingPayments->sum('amount');
    }

    /**
     * Sisa tagihan yang masih dapat diajukan bukti pembayarannya oleh pelanggan.
     */
    public function getSubmittableAmountAttribute(): float
    {
        return max(0.0, $this->remaining_amount - $this->pending_verification_amount);
    }

    /**
     * Status pembayaran dinamis: 'Lunas', 'DP', 'Belum Bayar', 'Perlu Refund', atau 'Dibatalkan'.
     */
    public function getPaymentStatusAttribute(): string
    {
        $totalPaid = $this->total_paid;

        if ($this->isCancelled()) {
            return $totalPaid > 0 ? 'Perlu Refund' : 'Dibatalkan';
        }

        $totalAmount = (float) $this->total_amount;

        if ($totalPaid >= $totalAmount && $totalAmount > 0) {
            return 'Lunas';
        }

        if ($totalPaid > 0) {
            return 'DP';
        }

        return 'Belum Bayar';
    }

    /**
     * Cek apakah transaksi sudah lunas 100%.
     */
    public function isPaidOff(): bool
    {
        return $this->payment_status === 'Lunas';
    }

    /**
     * URL tautan WhatsApp untuk mengirimkan nota dan link pelacakan online ke pelanggan.
     */
    public function getWhatsappShareUrlAttribute(): ?string
    {
        $rawPhone = $this->customer?->phone;
        if (! $rawPhone) {
            return null;
        }

        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $rawPhone);
        if ($cleanPhone === '') {
            return null;
        }

        if (str_starts_with($cleanPhone, '620')) {
            $cleanPhone = '62'.substr($cleanPhone, 3);
        } elseif (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62'.substr($cleanPhone, 1);
        } elseif (str_starts_with($cleanPhone, '8')) {
            $cleanPhone = '62'.$cleanPhone;
        }

        $phoneLen = strlen($cleanPhone);
        if ($phoneLen < 9 || $phoneLen > 15) {
            return null;
        }

        $customerName = $this->customer?->name ?? 'Pelanggan';
        $statusLabel = $this->status instanceof TransactionStatus ? $this->status->value : (string) $this->status;
        $paymentStatus = $this->payment_status;
        $totalAmount = number_format((float) $this->total_amount, 0, ',', '.');
        $remainingAmount = (float) $this->remaining_amount;
        $lookupUrl = $this->public_lookup_url;

        $lines = [
            '*CUCI.IN - NOTIFIKASI LAUNDRY*',
            '',
            "Halo Kak {$customerName},",
            'Berikut rincian status pesanan laundry Anda:',
            '',
            "- No. Nota: *{$this->transaction_code}*",
            "- Status Cucian: *{$statusLabel}*",
            "- Status Pembayaran: *{$paymentStatus}*",
            "- Total Tagihan: *Rp {$totalAmount}*",
        ];

        $this->loadMissing('details.service');
        $minimumNotes = [];
        foreach ($this->details as $detail) {
            $minimum = $detail->chargedMinimumLabel();
            if ($minimum !== null) {
                $minimumNotes[] = ($detail->service?->name ?? 'Layanan')." (min. {$minimum})";
            }
        }
        if ($minimumNotes !== []) {
            $lines[] = '- Catatan: Termasuk tagihan minimum '.implode(', ', $minimumNotes);
        }

        if ($remainingAmount > 0) {
            $lines[] = '- Sisa Tagihan: Rp '.number_format($remainingAmount, 0, ',', '.');
        }

        $lines[] = '';
        $lines[] = 'Lacak progres cucian Anda secara real-time melalui tautan resmi:';
        $lines[] = $lookupUrl;
        $lines[] = '';
        $lines[] = 'Terima kasih telah mempercayakan cucian Anda kepada CUCI.IN.';

        $message = implode("\n", $lines);

        return "https://wa.me/{$cleanPhone}?text=".rawurlencode($message);
    }

    /**
     * Scope untuk menyaring cucian yang selesai namun belum diambil melebihi ambang hari.
     */
    public function scopeUnclaimedStorage($query, int $days = 14)
    {
        return $query->where('status', TransactionStatus::Selesai)
            ->where('updated_at', '<=', now()->subDays($days));
    }

    /**
     * Cek apakah cucian selesai disimpan melebihi ambang batas hari.
     */
    public function isStorageOverdue(int $days = 14): bool
    {
        return $this->status === TransactionStatus::Selesai
            && $this->updated_at !== null
            && $this->updated_at <= now()->subDays($days);
    }
}
