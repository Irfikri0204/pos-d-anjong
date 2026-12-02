<?php

namespace App\Services;

use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Void = membatalkan seluruh transaksi. Stok dikembalikan, poin member ditarik,
 * dan penjualan tidak lagi dihitung di kas shift maupun laporan.
 *
 * Void hanya untuk transaksi di shift yang MASIH TERBUKA (uang masih di laci yang sama).
 * Transaksi dari shift yang sudah ditutup dikoreksi lewat Retur agar refund tercatat di kas yang sedang berjalan.
 */
class VoidService
{
    public function __construct(private StockService $stock) {}

    public function void(Sale $sale, User $user, string $reason): Sale
    {
        return DB::transaction(function () use ($sale, $user, $reason) {
            $locked = Sale::with(['items', 'cashShift'])->lockForUpdate()->findOrFail($sale->id);

            self::ensureVoidable($locked);

            $this->stock->lockProducts($locked->items->pluck('product_id')->all());

            foreach ($locked->items as $item) {
                $this->stock->move(
                    $item->product_id, (float) $item->qty, StockMovementType::Void, $locked,
                    "Void {$locked->invoice_number}", $user->id,
                );
            }

            if ($locked->customer_id && $locked->points_earned > 0) {
                $customer = Customer::withTrashed()->lockForUpdate()->find($locked->customer_id);
                $customer?->forceFill(['points' => max(0, $customer->points - $locked->points_earned)])->saveQuietly();
            }

            $locked->update([
                'status' => SaleStatus::Voided,
                'voided_by' => $user->id,
                'voided_at' => now(),
                'void_reason' => trim($reason),
            ]);

            activity('penjualan')->performedOn($locked)->causedBy($user)
                ->withProperties(['alasan' => trim($reason), 'total' => (float) $locked->total])
                ->log("Void transaksi {$locked->invoice_number}");

            return $locked;
        });
    }

    /**
     * @throws BusinessException
     */
    public static function ensureVoidable(Sale $sale): void
    {
        if ($sale->status === SaleStatus::Voided) {
            throw new BusinessException('Transaksi ini sudah di-void.');
        }

        if ($sale->status !== SaleStatus::Completed) {
            throw new BusinessException('Transaksi yang sudah memiliki retur tidak dapat di-void.');
        }

        if (! $sale->loadMissing('cashShift')->cashShift?->isOpen()) {
            throw new BusinessException('Shift transaksi ini sudah ditutup. Gunakan Retur Penjualan untuk mengembalikan barang & uang.');
        }
    }

    public static function voidable(Sale $sale): bool
    {
        try {
            self::ensureVoidable($sale);

            return true;
        } catch (BusinessException) {
            return false;
        }
    }
}
