<?php

namespace App\Services;

use App\Enums\AdjustmentReason;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Models\StockAdjustment;
use App\Models\User;
use App\Support\DocumentNumber;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Penyesuaian stok / stock opname: stok sistem disamakan dengan stok fisik.
 */
class StockAdjustmentService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  list<array{product_id: int, physical_stock: float|string, reason: string}>  $items
     * @return Collection<int, StockAdjustment>
     */
    public function create(array $items, User $user, ?string $notes = null): Collection
    {
        return DB::transaction(function () use ($items, $user, $notes) {
            $products = $this->stock->lockProducts(array_column($items, 'product_id'));
            $number = DocumentNumber::next('ADJ', 'stock_adjustments', 'adjustment_number');

            $adjustments = collect();

            foreach ($items as $item) {
                $product = $products[$item['product_id']] ?? throw new BusinessException('Produk tidak ditemukan atau sudah dihapus.');
                $reason = AdjustmentReason::from($item['reason']);

                // Selisih dihitung dari stok sistem SAAT INI (setelah dikunci), bukan angka yang tampil di layar.
                $system = round((float) $product->stock, 2);
                $physical = round((float) $item['physical_stock'], 2);
                $difference = round($physical - $system, 2);

                $adjustment = StockAdjustment::create([
                    'adjustment_number' => $number,
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'system_stock' => $system,
                    'physical_stock' => $physical,
                    'difference' => $difference,
                    'reason' => $reason,
                    'notes' => $notes,
                ]);

                if ($difference != 0) {
                    $this->stock->move(
                        $product, $difference, StockMovementType::Adjustment, $adjustment,
                        "{$number} · {$reason->label()}", $user->id,
                    );
                }

                $adjustments->push($adjustment);
            }

            activity('stok')->performedOn($adjustments->first())->causedBy($user)
                ->withProperties([
                    'produk' => $adjustments->count(),
                    'berselisih' => $adjustments->filter(fn ($a) => (float) $a->difference != 0)->count(),
                ])
                ->log("Penyesuaian stok {$number}");

            return $adjustments;
        });
    }
}
