<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionDetail extends Model
{
    use HasFactory;

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'transaction_id',
        'service_id',
        'weight',
        'unit_price',
        'subtotal',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * Gunakan nominal nota karena batas minimum katalog bisa berubah.
     */
    public function chargedMinimumLabel(): ?string
    {
        if ((float) $this->unit_price <= 0) {
            return null;
        }

        $quantity = round((float) $this->subtotal / (float) $this->unit_price, 2);
        if ($quantity <= (float) $this->weight) {
            return null;
        }

        return number_format($quantity, 2, ',', '.').' '.($this->service?->unit ?? 'kg');
    }

    /**
     * Relasi ke Transaction (many-to-one).
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    /**
     * Relasi ke Service (many-to-one).
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }
}
