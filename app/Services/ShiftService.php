<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Enums\ShiftStatus;
use App\Exceptions\BusinessException;
use App\Models\CashShift;
use App\Models\SalePayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Buka/tutup shift kasir (cash register).
 * Kas seharusnya = modal awal + penjualan tunai - refund tunai.
 */
class ShiftService
{
    public function open(User $user, float $openingCash, ?string $note = null): CashShift
    {
        return DB::transaction(function () use ($user, $openingCash, $note) {
            // Kunci baris user agar dua klik "Buka Shift" bersamaan tidak membuat dua shift.
            User::whereKey($user->id)->lockForUpdate()->first();

            if (CashShift::where('user_id', $user->id)->open()->exists()) {
                throw new BusinessException('Anda masih memiliki shift yang terbuka. Tutup shift tersebut terlebih dahulu.');
            }

            $shift = CashShift::create([
                'user_id' => $user->id,
                'status' => ShiftStatus::Open,
                'opened_at' => now(),
                'opening_cash' => round(max(0, $openingCash), 2),
                'opening_note' => $note,
            ]);

            activity('shift')->performedOn($shift)->causedBy($user)
                ->withProperties(['modal' => (float) $shift->opening_cash])
                ->log("Buka shift #{$shift->id}");

            return $shift;
        });
    }

    /**
     * Ringkasan shift (dihitung langsung dari transaksi; dipakai saat shift masih terbuka maupun laporan).
     *
     * @return array{transactions: int, voided: int, gross_sales: float, cash_sales: float, cash_refunds: float,
     *               expected_cash: float, by_method: array<string, float>, refunds_total: float, items_sold: float}
     */
    public function summary(CashShift $shift): array
    {
        $valid = $shift->sales()->where('status', '!=', SaleStatus::Voided->value);

        $byMethod = SalePayment::query()
            ->whereIn('sale_id', (clone $valid)->select('id'))
            ->groupBy('method')
            ->selectRaw('method, SUM(amount) as total')
            ->pluck('total', 'method')
            ->map(fn ($v) => (float) $v);

        $methods = [];
        foreach (PaymentMethod::payable() as $method) {
            $methods[$method->value] = $byMethod[$method->value] ?? 0.0;
        }

        $cashSales = $methods[PaymentMethod::Cash->value];
        $cashRefunds = (float) $shift->saleReturns()->where('refund_method', PaymentMethod::Cash->value)->sum('refund_amount');
        $refundsTotal = (float) $shift->saleReturns()->sum('refund_amount');

        return [
            'transactions' => (clone $valid)->count(),
            'voided' => $shift->sales()->where('status', SaleStatus::Voided->value)->count(),
            'gross_sales' => (float) (clone $valid)->sum('total'),
            'items_sold' => (float) DB::table('sale_items')->whereIn('sale_id', (clone $valid)->select('id'))->sum('qty'),
            'by_method' => $methods,
            'cash_sales' => $cashSales,
            'cash_refunds' => $cashRefunds,
            'refunds_total' => $refundsTotal,
            'expected_cash' => round((float) $shift->opening_cash + $cashSales - $cashRefunds, 2),
        ];
    }

    public function close(CashShift $shift, float $actualCash, ?string $note = null): CashShift
    {
        return DB::transaction(function () use ($shift, $actualCash, $note) {
            $locked = CashShift::lockForUpdate()->findOrFail($shift->id);

            if (! $locked->isOpen()) {
                throw new BusinessException('Shift ini sudah ditutup.');
            }

            $summary = $this->summary($locked);
            $actual = round(max(0, $actualCash), 2);

            $locked->update([
                'status' => ShiftStatus::Closed,
                'closed_at' => now(),
                'cash_sales' => $summary['cash_sales'],
                'cash_refunds' => $summary['cash_refunds'],
                'expected_cash' => $summary['expected_cash'],
                'actual_cash' => $actual,
                'difference' => round($actual - $summary['expected_cash'], 2),
                'closing_note' => $note,
            ]);

            // Penutup bisa supervisor, jadi memakai user yang sedang login bila ada.
            activity('shift')->performedOn($locked)->causedBy(auth()->user() ?? $locked->user()->first())
                ->withProperties(['kas_seharusnya' => $summary['expected_cash'], 'kas_aktual' => $actual, 'selisih' => (float) $locked->difference])
                ->log("Tutup shift #{$locked->id}");

            return $locked;
        });
    }
}
