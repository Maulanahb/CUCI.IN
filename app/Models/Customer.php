<?php

namespace App\Models;

use App\Support\IndonesianMobileNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'phone',
        'address',
    ];

    /**
     * @param  Builder<Customer>  $query
     * @return Builder<Customer>
     */
    public function scopeWithMobileNumber(Builder $query, string $phone): Builder
    {
        $variants = IndonesianMobileNumber::variants($phone);

        if ($variants === []) {
            return $query->whereRaw('1 = 0');
        }

        $compact = self::compactPhoneSql();
        $placeholders = implode(', ', array_fill(0, count($variants), '?'));

        return $query->whereRaw("{$compact} in ({$placeholders})", [...IndonesianMobileNumber::Separators, ...$variants]);
    }

    /**
     * @param  Builder<Customer>  $query
     * @return Builder<Customer>
     */
    public function scopeWithPhoneSearch(Builder $query, string $search): Builder
    {
        return $query->where(function (Builder $phones) use ($search): void {
            $phones->where('customers.phone', 'like', "%{$search}%");

            $compact = self::compactPhoneSql();
            foreach (IndonesianMobileNumber::searchPatterns($search) as $pattern) {
                $phones->orWhereRaw("{$compact} like ?", [...IndonesianMobileNumber::Separators, $pattern]);
            }
        });
    }

    private static function compactPhoneSql(): string
    {
        return array_reduce(
            IndonesianMobileNumber::Separators,
            fn (string $sql): string => "replace({$sql}, ?, '')",
            'customers.phone',
        );
    }

    /**
     * Relasi ke User (one-to-one inverse).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke Transaction (one-to-many).
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'customer_id');
    }

    /**
     * Dapatkan link WhatsApp langsung untuk nomor pelanggan.
     */
    public function getWhatsappUrlAttribute(): ?string
    {
        if (! $this->phone) {
            return null;
        }

        $digits = preg_replace('/[^\d]/', '', $this->phone);

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return "https://wa.me/{$digits}";
    }
}
