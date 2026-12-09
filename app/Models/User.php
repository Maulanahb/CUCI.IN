<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'google_id',
        'password',
        'role',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /**
     * Relasi ke Customer (one-to-one).
     */
    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class, 'user_id');
    }

    /**
     * Relasi ke Payment yang dicatat oleh user ini.
     */
    public function createdPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'created_by');
    }

    /**
     * Relasi ke Payment yang diverifikasi oleh user ini.
     */
    public function verifiedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'verified_by');
    }

    /**
     * Relasi ke riwayat status cucian yang diubah oleh user ini.
     */
    public function laundryStatusHistories(): HasMany
    {
        return $this->hasMany(LaundryStatusHistory::class, 'changed_by');
    }

    /**
     * Relasi ke complaint yang ditangani oleh user ini.
     */
    public function handledComplaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'handled_by');
    }

    /**
     * Relasi ke riwayat kunci idempotensi yang dibuat oleh user ini.
     */
    public function idempotencyKeys(): HasMany
    {
        return $this->hasMany(IdempotencyKey::class, 'user_id');
    }

    /**
     * Periksa apakah akun memiliki riwayat transaksi atau aktivitas operasional yang mengunci penghapusan permanen.
     */
    public function hasOperationalHistory(): bool
    {
        $preloadedKeys = [
            'created_payments_exists',
            'verified_payments_exists',
            'laundry_status_histories_exists',
            'handled_complaints_exists',
            'has_customer_transactions',
        ];

        $allPreloaded = true;
        foreach ($preloadedKeys as $key) {
            if (! array_key_exists($key, $this->attributes)) {
                $allPreloaded = false;
                break;
            }
        }

        if ($allPreloaded) {
            foreach ($preloadedKeys as $key) {
                if ((bool) $this->attributes[$key]) {
                    return true;
                }
            }

            return false;
        }

        return $this->createdPayments()->exists()
            || $this->verifiedPayments()->exists()
            || $this->laundryStatusHistories()->exists()
            || $this->handledComplaints()->exists()
            || $this->customer()->whereHas('transactions')->exists();
    }
}
