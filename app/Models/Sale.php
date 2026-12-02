<?php

namespace App\Models;

use App\Enums\DiscountType;
use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'user_id',
        'cash_shift_id',
        'customer_id',
        'status',
        'payment_method',
        'gross_amount',
        'item_discount_total',
        'subtotal',
        'discount_type',
        'discount_value',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'total',
        'cost_total',
        'paid_amount',
        'change_amount',
        'returned_amount',
        'points_earned',
        'notes',
        'voided_by',
        'voided_at',
        'void_reason',
    ];

    protected $attributes = [
        'status' => 'completed',
        'returned_amount' => 0,
        'points_earned' => 0,
    ];

    protected function casts(): array
    {
        return [
            'status' => SaleStatus::class,
            'payment_method' => PaymentMethod::class,
            'discount_type' => DiscountType::class,
            'gross_amount' => 'decimal:2',
            'item_discount_total' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'cost_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'returned_amount' => 'decimal:2',
            'points_earned' => 'integer',
            'voided_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function cashShift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SaleReturn::class);
    }

    /**
     * Penjualan yang dihitung dalam omzet (bukan void).
     */
    public function scopeValid(Builder $query): void
    {
        $query->where('status', '!=', SaleStatus::Voided->value);
    }

    public function isVoided(): bool
    {
        return $this->status === SaleStatus::Voided;
    }

    /**
     * Total bersih setelah dikurangi retur.
     */
    public function netTotal(): float
    {
        return round((float) $this->total - (float) $this->returned_amount, 2);
    }
}
