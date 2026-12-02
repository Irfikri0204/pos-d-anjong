<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Models\Purchase;
use App\Models\User;
use App\Support\DocumentNumber;
use Illuminate\Support\Facades\DB;

/**
 * Pembelian / stok masuk dari supplier.
 */
class PurchaseService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  array{supplier_id: int, purchase_date: string, reference_number?: ?string, notes?: ?string,
     *               items: list<array{product_id: int, qty: float|string, cost_price: float|string}>}  $data
     */
    public function create(array $data, User $user): Purchase
    {
        return DB::transaction(function () use ($data, $user) {
            $products = $this->stock->lockProducts(array_column($data['items'], 'product_id'));

            // Total dihitung ulang di server, tidak memakai angka dari browser.
            $lines = [];
            foreach ($data['items'] as $item) {
                $product = $products[$item['product_id']] ?? throw new BusinessException('Produk tidak ditemukan atau sudah dihapus.');
                $qty = round((float) $item['qty'], 2);
                $cost = round((float) $item['cost_price'], 2);

                if ($qty <= 0) {
                    throw new BusinessException("Qty {$product->name} harus lebih dari 0.");
                }

                $lines[] = ['product' => $product, 'qty' => $qty, 'cost' => $cost, 'subtotal' => round($qty * $cost, 2)];
            }

            $purchase = Purchase::create([
                'purchase_number' => DocumentNumber::next('PO', 'purchases', 'purchase_number'),
                'supplier_id' => $data['supplier_id'],
                'user_id' => $user->id,
                'reference_number' => $data['reference_number'] ?? null,
                'purchase_date' => $data['purchase_date'],
                'total' => round(array_sum(array_column($lines, 'subtotal')), 2),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $purchase->items()->create([
                    'product_id' => $line['product']->id,
                    'qty' => $line['qty'],
                    'cost_price' => $line['cost'],
                    'subtotal' => $line['subtotal'],
                ]);

                $this->stock->move(
                    $line['product'], $line['qty'], StockMovementType::Purchase, $purchase,
                    "Pembelian {$purchase->purchase_number}", $user->id,
                );

                // Harga beli produk mengikuti harga pembelian terakhir.
                if ((float) $line['product']->cost_price !== $line['cost']) {
                    $line['product']->update(['cost_price' => $line['cost']]);
                }
            }

            activity('pembelian')->performedOn($purchase)->causedBy($user)
                ->withProperties(['total' => (float) $purchase->total, 'item' => count($lines)])
                ->log("Pembelian {$purchase->purchase_number}");

            return $purchase;
        });
    }
}
