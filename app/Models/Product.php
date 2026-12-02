<?php

namespace App\Models;

use App\Exceptions\BusinessException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Product extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    /**
     * Catatan: kolom "stock" sengaja TIDAK fillable.
     * Stok hanya boleh berubah lewat StockService agar selalu tercatat di stock_movements.
     */
    protected $fillable = [
        'sku',
        'barcode',
        'name',
        'category_id',
        'unit_id',
        'cost_price',
        'selling_price',
        'min_stock',
        'image',
        'is_active',
    ];

    protected $attributes = [
        'stock' => 0,
        'min_stock' => 0,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'stock' => 'decimal:2',
            'min_stock' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Produk yang sudah pernah terjual tidak boleh dihapus permanen.
        static::forceDeleting(function (Product $product) {
            if ($product->hasBeenSold()) {
                throw new BusinessException('Produk sudah pernah terjual sehingga tidak dapat dihapus permanen.');
            }
        });
    }

    // ---------------------------------------------------------------- Relasi

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function purchaseItems(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function stockAdjustments(): HasMany
    {
        return $this->hasMany(StockAdjustment::class);
    }

    // ---------------------------------------------------------------- Scope

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeLowStock(Builder $query): void
    {
        $query->whereColumn('stock', '<=', 'min_stock');
    }

    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%")
                ->orWhere('barcode', $term);
        });
    }

    /**
     * Filter daftar produk (dipakai tabel & export Excel).
     *
     * @param  array{search?: ?string, category?: mixed, status?: ?string, stock?: ?string}  $filters
     *                                                                                                 status: aktif|nonaktif|dihapus, stock: menipis|habis
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $category = $filters['category'] ?? null;

        $query->search($filters['search'] ?? null)
            ->when(filled($category), fn (Builder $q) => $q->where('category_id', (int) $category))
            ->when(($filters['status'] ?? null) === 'aktif', fn (Builder $q) => $q->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'nonaktif', fn (Builder $q) => $q->where('is_active', false))
            ->when(($filters['status'] ?? null) === 'dihapus', fn (Builder $q) => $q->onlyTrashed())
            ->when(($filters['stock'] ?? null) === 'menipis', fn (Builder $q) => $q->lowStock()->where('stock', '>', 0))
            ->when(($filters['stock'] ?? null) === 'habis', fn (Builder $q) => $q->where('stock', '<=', 0));
    }

    // ---------------------------------------------------------------- Helper

    public function hasBeenSold(): bool
    {
        return $this->saleItems()->exists();
    }

    public function isLowStock(): bool
    {
        return (float) $this->stock <= (float) $this->min_stock;
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->image ? Storage::disk('public')->url($this->image) : null);
    }

    /**
     * Margin kotor per unit (harga jual - harga beli).
     */
    protected function margin(): Attribute
    {
        return Attribute::get(fn () => round((float) $this->selling_price - (float) $this->cost_price, 2));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('produk')
            ->logOnly(['sku', 'barcode', 'name', 'category_id', 'unit_id', 'cost_price', 'selling_price', 'min_stock', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
