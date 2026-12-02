<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu perubahan stok produk.
 * Setiap perubahan mengunci baris produk (lockForUpdate) dan mencatat stock_movements.
 */
class StockService
{
    /**
     * Ubah stok sebesar $qty (positif = masuk, negatif = keluar).
     *
     * @param  bool  $allowNegative  izinkan stok akhir < 0 (default: tolak)
     */
    public function move(
        Product|int $product,
        float $qty,
        StockMovementType $type,
        ?Model $reference = null,
        ?string $notes = null,
        ?int $userId = null,
        bool $allowNegative = false,
    ): StockMovement {
        return DB::transaction(function () use ($product, $qty, $type, $reference, $notes, $userId, $allowNegative) {
            $locked = Product::withTrashed()->lockForUpdate()->findOrFail($product instanceof Product ? $product->id : $product);

            $before = round((float) $locked->stock, 2);
            $after = round($before + $qty, 2);

            if (! $allowNegative && $after < 0) {
                throw new BusinessException("Stok {$locked->name} tidak cukup (tersedia ".angka($before, 2).').', [
                    'product_id' => $locked->id,
                    'available' => $before,
                    'requested' => abs($qty),
                ]);
            }

            $locked->forceFill(['stock' => $after])->saveQuietly();

            if ($product instanceof Product) {
                $product->setRawAttributes(array_merge($product->getAttributes(), ['stock' => $after]), true);
            }

            return StockMovement::create([
                'product_id' => $locked->id,
                'type' => $type,
                'qty' => round($qty, 2),
                'stock_before' => $before,
                'stock_after' => $after,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'user_id' => $userId ?? auth()->id(),
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Kunci banyak produk sekaligus, berurutan menurut ID agar tidak terjadi deadlock
     * antar transaksi yang mengunci produk yang sama dengan urutan berbeda.
     * Harus dipanggil di dalam DB::transaction().
     *
     * @param  list<int>  $ids
     * @return Collection<int, Product> keyed by id
     */
    public function lockProducts(array $ids)
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return Product::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }

    /**
     * Catat stok awal produk baru (dipakai saat tambah produk / import).
     */
    public function initial(Product $product, float $qty, ?string $notes = 'Stok awal'): ?StockMovement
    {
        if ($qty <= 0) {
            return null;
        }

        return $this->move($product, $qty, StockMovementType::Initial, null, $notes);
    }
}
