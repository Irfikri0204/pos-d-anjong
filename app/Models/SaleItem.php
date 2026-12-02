<?php

namespace App\Models;

use App\Enums\DiscountType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'product_id',
        'product_name',
        'sku',
        'unit_name',
        'price',
        'cost_price',
        'qty',
        'discount_type',
        'discount_value',
        'discount',
        'subtotal',
        'returned_qty',
    ];

    protected $attributes = [
        'returned_qty' => 0,
    ];

    protected function casts(): array
    {
        return [
            'discount_type' => DiscountType::class,
            'price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'qty' => 'decimal:2',
            'discount_value' => 'decimal:2',
            'discount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'returned_qty' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function returnItems(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class);
    }

    public function returnableQty(): float
    {
        return round((float) $this->qty - (float) $this->returned_qty, 2);
    }

    /**
     * Harga bersih per unit setelah diskon item (dasar nilai refund).
     */
    public function netUnitPrice(): float
    {
        return (float) $this->qty > 0 ? round((float) $this->subtotal / (float) $this->qty, 2) : 0.0;
    }
}
