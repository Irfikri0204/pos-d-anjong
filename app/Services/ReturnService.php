<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Models\CashShift;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use App\Support\DocumentNumber;
use App\Support\LoyaltyPoints;
use Illuminate\Support\Facades\DB;

/**
 * Retur penjualan per item. Stok kembali, refund dicatat, poin member disesuaikan.
 *
 * Nilai refund = harga bersih item (setelah diskon item) x qty, lalu disesuaikan proporsional
 * dengan diskon transaksi & PPN (rasio total / subtotal), sehingga total semua retur
 * tidak pernah melebihi total yang dibayar pelanggan.
 */
class ReturnService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  list<array{sale_item_id: int, qty: float|string}>  $items
     */
    public function create(Sale $sale, array $items, PaymentMethod $refundMethod, string $reason, User $user): SaleReturn
    {
        if ($refundMethod === PaymentMethod::Split) {
            throw new BusinessException('Pilih satu metode refund.');
        }

        return DB::transaction(function () use ($sale, $items, $refundMethod, $reason, $user) {
            $locked = Sale::with(['items.product.unit:id,allow_decimal', 'cashShift'])->lockForUpdate()->findOrFail($sale->id);

            if ($locked->status === SaleStatus::Voided) {
                throw new BusinessException('Transaksi yang sudah di-void tidak dapat diretur.');
            }

            $saleItems = $locked->items->keyBy('id');
            $requested = collect($items)
                ->filter(fn ($i) => (float) ($i['qty'] ?? 0) > 0)
                ->mapWithKeys(fn ($i) => [(int) $i['sale_item_id'] => round((float) $i['qty'], 2)]);

            if ($requested->isEmpty()) {
                throw new BusinessException('Isi qty retur minimal satu item.');
            }

            foreach ($requested as $itemId => $qty) {
                $item = $saleItems[$itemId] ?? throw new BusinessException('Item tidak termasuk dalam transaksi ini.');

                if ($qty > $item->returnableQty()) {
                    throw new BusinessException("Qty retur {$item->product_name} melebihi sisa yang bisa diretur (".qty($item->returnableQty()).').');
                }

                if (! $item->product?->unit?->allow_decimal && floor($qty) != $qty) {
                    throw new BusinessException("Qty retur {$item->product_name} harus bilangan bulat.");
                }
            }

            $this->stock->lockProducts($saleItems->only($requested->keys()->all())->pluck('product_id')->all());

            // ---- Hitung refund
            $ratio = (float) $locked->subtotal > 0 ? (float) $locked->total / (float) $locked->subtotal : 0.0;
            $remaining = round((float) $locked->total - (float) $locked->returned_amount, 2);

            $lines = [];
            foreach ($requested as $itemId => $qty) {
                $item = $saleItems[$itemId];
                $lines[$itemId] = round($item->netUnitPrice() * $qty * $ratio);
            }

            $fullyReturned = $saleItems->every(fn ($item) => round($item->returnableQty() - ($requested[$item->id] ?? 0), 2) <= 0);
            $refund = $fullyReturned ? $remaining : min($remaining, array_sum($lines));

            // Selisih pembulatan pada retur terakhir dibebankan ke baris terakhir agar total pas.
            if ($fullyReturned && $lines) {
                $lastKey = array_key_last($lines);
                $lines[$lastKey] = round($lines[$lastKey] + ($refund - array_sum($lines)), 2);
            }

            // ---- Simpan
            $return = SaleReturn::create([
                'return_number' => DocumentNumber::next('RTN', 'sale_returns', 'return_number'),
                'sale_id' => $locked->id,
                'user_id' => $user->id,
                'cash_shift_id' => $this->refundShiftId($user, $locked),
                'refund_method' => $refundMethod,
                'refund_amount' => $refund,
                'reason' => trim($reason),
            ]);

            foreach ($requested as $itemId => $qty) {
                $item = $saleItems[$itemId];

                $return->items()->create([
                    'sale_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'qty' => $qty,
                    'price' => round($lines[$itemId] / $qty, 2),
                    'cost_price' => (float) $item->cost_price,
                    'subtotal' => $lines[$itemId],
                ]);

                $item->increment('returned_qty', $qty);

                $this->stock->move($item->product_id, $qty, StockMovementType::SaleReturn, $return,
                    "Retur {$return->return_number} ({$locked->invoice_number})", $user->id);
            }

            $returnedAmount = round((float) $locked->returned_amount + $refund, 2);
            $allReturned = $locked->items()->get()->every(fn ($i) => $i->returnableQty() <= 0);

            // Poin disesuaikan dengan nilai belanja bersih setelah retur.
            $newPoints = $locked->customer_id ? min($locked->points_earned, LoyaltyPoints::for((float) $locked->total - $returnedAmount)) : 0;
            $pointsToRemove = $locked->points_earned - $newPoints;

            if ($locked->customer_id && $pointsToRemove > 0) {
                $customer = Customer::withTrashed()->lockForUpdate()->find($locked->customer_id);
                $customer?->forceFill(['points' => max(0, $customer->points - $pointsToRemove)])->saveQuietly();
            }

            $locked->update([
                'returned_amount' => $returnedAmount,
                'status' => $allReturned ? SaleStatus::Returned : SaleStatus::PartiallyReturned,
                'points_earned' => $locked->customer_id ? $newPoints : $locked->points_earned,
            ]);

            activity('penjualan')->performedOn($return)->causedBy($user)
                ->withProperties(['invoice' => $locked->invoice_number, 'refund' => $refund, 'metode' => $refundMethod->value])
                ->log("Retur {$return->return_number} untuk {$locked->invoice_number}");

            return $return;
        });
    }

    /**
     * Shift tempat uang refund dikeluarkan: shift terbuka milik user yang memproses,
     * atau shift transaksi asal bila masih terbuka. Null = di luar laci kas mana pun.
     */
    public function refundShiftId(User $user, Sale $sale): ?int
    {
        return CashShift::where('user_id', $user->id)->open()->value('id')
            ?? ($sale->cashShift?->isOpen() ? $sale->cash_shift_id : null);
    }

    /**
     * Perkiraan refund untuk ditampilkan di form (perhitungan final tetap di create()).
     *
     * @param  array<int, float>  $qtyBySaleItem
     */
    public function preview(Sale $sale, array $qtyBySaleItem): float
    {
        $ratio = (float) $sale->subtotal > 0 ? (float) $sale->total / (float) $sale->subtotal : 0.0;
        $remaining = round((float) $sale->total - (float) $sale->returned_amount, 2);
        $sum = 0.0;
        $fully = true;

        foreach ($sale->items as $item) {
            $qty = min((float) ($qtyBySaleItem[$item->id] ?? 0), $item->returnableQty());
            $sum += round($item->netUnitPrice() * max(0, $qty) * $ratio);
            if (round($item->returnableQty() - $qty, 2) > 0) {
                $fully = false;
            }
        }

        return $fully ? $remaining : min($remaining, $sum);
    }
}
