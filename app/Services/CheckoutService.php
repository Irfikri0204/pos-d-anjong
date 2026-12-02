<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessException;
use App\Exceptions\InsufficientStockException;
use App\Http\Requests\CheckoutRequest;
use App\Models\CashShift;
use App\Models\Customer;
use App\Models\HeldCart;
use App\Models\Sale;
use App\Models\User;
use App\Support\CartCalculator;
use App\Support\DocumentNumber;
use App\Support\LoyaltyPoints;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Checkout penjualan. Semua angka dihitung ulang di server dari data database:
 * harga jual, harga beli (HPP), diskon, pajak, total, pembayaran, dan kembalian.
 */
class CheckoutService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  array{items: list<array{product_id: int, qty: float|string, discount_type?: ?string, discount_value?: float|string|null}>,
     *               customer_id?: ?int, discount_type?: ?string, discount_value?: float|string|null,
     *               payments: list<array{method: string, amount: float|string, reference?: ?string}>,
     *               notes?: ?string, held_cart_id?: ?int}  $data
     *
     * @throws ValidationException
     * @throws InsufficientStockException
     * @throws BusinessException
     */
    public function checkout(User $user, array $data): Sale
    {
        $data = Validator::make($data, CheckoutRequest::rulesFor(), CheckoutRequest::messagesFor(), CheckoutRequest::attributesFor())->validate();

        return DB::transaction(function () use ($user, $data) {
            $shift = CashShift::where('user_id', $user->id)->open()->lockForUpdate()->first();

            if (! $shift) {
                throw new BusinessException('Anda belum membuka shift. Buka shift terlebih dahulu sebelum bertransaksi.');
            }

            $products = $this->stock->lockProducts(array_column($data['items'], 'product_id'));
            $products->load('unit:id,name,allow_decimal');

            // ---- Cek produk & stok (semua dikumpulkan agar kasir melihat seluruh masalah sekaligus)
            $problems = [];
            $lines = [];

            foreach ($data['items'] as $key => $item) {
                $product = $products[$item['product_id']] ?? null;

                if (! $product || ! $product->is_active) {
                    throw new BusinessException('Produk '.($product?->name ?? '#'.$item['product_id']).' tidak tersedia (nonaktif atau sudah dihapus).');
                }

                $qty = round((float) $item['qty'], 2);

                if (! $product->unit->allow_decimal && floor($qty) != $qty) {
                    throw new BusinessException("Qty {$product->name} harus bilangan bulat (satuan {$product->unit->name}).");
                }

                if ($qty > (float) $product->stock) {
                    $problems[] = [
                        'product_id' => $product->id,
                        'name' => $product->name,
                        'unit' => $product->unit->name,
                        'requested' => $qty,
                        'available' => (float) $product->stock,
                    ];
                }

                $lines[$key] = [
                    'product' => $product,
                    'price' => (float) $product->selling_price,
                    'qty' => $qty,
                    'discount_type' => filled($item['discount_type'] ?? null) ? $item['discount_type'] : null,
                    'discount_value' => (float) ($item['discount_value'] ?? 0),
                ];
            }

            if ($problems) {
                throw new InsufficientStockException($problems);
            }

            // ---- Hitung total (rumus yang sama dengan layar kasir)
            $taxEnabled = (bool) setting('tax_enabled');
            $calc = CartCalculator::calculate(
                $lines,
                filled($data['discount_type'] ?? null) ? $data['discount_type'] : null,
                $data['discount_value'] ?? 0,
                $taxEnabled,
                (float) setting('tax_rate'),
            );

            $payment = $this->resolvePayments($data['payments'], $calc['total']);

            // ---- Simpan
            $customer = filled($data['customer_id'] ?? null) ? Customer::lockForUpdate()->find($data['customer_id']) : null;
            $points = $customer ? LoyaltyPoints::for($calc['total']) : 0;

            $costTotal = 0.0;
            foreach ($lines as $line) {
                $costTotal += round((float) $line['product']->cost_price * $line['qty'], 2);
            }

            $sale = Sale::create([
                'invoice_number' => DocumentNumber::next(setting('invoice_prefix') ?: 'INV', 'sales', 'invoice_number'),
                'user_id' => $user->id,
                'cash_shift_id' => $shift->id,
                'customer_id' => $customer?->id,
                'status' => SaleStatus::Completed,
                'payment_method' => $payment['method'],
                'gross_amount' => $calc['gross_amount'],
                'item_discount_total' => $calc['item_discount_total'],
                'subtotal' => $calc['subtotal'],
                'discount_type' => $calc['discount_amount'] > 0 ? $data['discount_type'] : null,
                'discount_value' => $calc['discount_amount'] > 0 ? (float) $data['discount_value'] : 0,
                'discount_amount' => $calc['discount_amount'],
                'tax_rate' => $calc['tax_rate'],
                'tax_amount' => $calc['tax_amount'],
                'total' => $calc['total'],
                'cost_total' => round($costTotal, 2),
                'paid_amount' => $payment['paid'],
                'change_amount' => $payment['change'],
                'points_earned' => $points,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($lines as $key => $line) {
                $product = $line['product'];
                $amounts = $calc['lines'][$key];

                $sale->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'unit_name' => $product->unit->name,
                    'price' => $line['price'],
                    'cost_price' => (float) $product->cost_price,
                    'qty' => $line['qty'],
                    'discount_type' => $amounts['discount'] > 0 ? $line['discount_type'] : null,
                    'discount_value' => $amounts['discount'] > 0 ? $line['discount_value'] : 0,
                    'discount' => $amounts['discount'],
                    'subtotal' => $amounts['subtotal'],
                ]);

                $this->stock->move($product, -$line['qty'], StockMovementType::Sale, $sale, "Penjualan {$sale->invoice_number}", $user->id);
            }

            foreach ($payment['rows'] as $row) {
                $sale->payments()->create($row);
            }

            if ($points > 0) {
                $customer->increment('points', $points);
            }

            if (filled($data['held_cart_id'] ?? null)) {
                HeldCart::whereKey($data['held_cart_id'])->where('user_id', $user->id)->delete();
            }

            return $sale;
        });
    }

    /**
     * Validasi pembayaran & hitung kembalian.
     * - Non-tunai tidak boleh melebihi total (tidak ada kembalian dari QRIS/transfer/debit).
     * - Kembalian hanya dari uang tunai. Nominal tunai yang disimpan = tunai diterima - kembalian.
     *
     * @return array{method: PaymentMethod, paid: float, change: float, rows: list<array{method: string, amount: float, reference: ?string}>}
     */
    public function resolvePayments(array $payments, float $total): array
    {
        $payments = array_values(array_filter($payments, fn ($p) => round((float) $p['amount'], 2) > 0));

        if ($total > 0 && $payments === []) {
            throw new BusinessException('Masukkan nominal pembayaran.');
        }

        $cash = 0.0;
        $nonCash = [];
        foreach ($payments as $p) {
            $amount = round((float) $p['amount'], 2);
            if ($p['method'] === PaymentMethod::Cash->value) {
                $cash += $amount;
            } else {
                $nonCash[] = ['method' => $p['method'], 'amount' => $amount, 'reference' => filled($p['reference'] ?? null) ? $p['reference'] : null];
            }
        }

        $nonCashTotal = array_sum(array_column($nonCash, 'amount'));

        if ($nonCashTotal > $total) {
            throw new BusinessException('Pembayaran non-tunai ('.rupiah($nonCashTotal).') melebihi total belanja ('.rupiah($total).').');
        }

        $paid = round($cash + $nonCashTotal, 2);

        if ($paid < $total) {
            throw new BusinessException('Pembayaran kurang '.rupiah($total - $paid).'.');
        }

        $change = round($paid - $total, 2);
        $rows = $nonCash;
        $cashApplied = round($cash - $change, 2);

        if ($cashApplied > 0 || ($total == 0 && $rows === [])) {
            array_unshift($rows, ['method' => PaymentMethod::Cash->value, 'amount' => $cashApplied, 'reference' => null]);
        }

        $methods = array_unique(array_column($rows, 'method'));

        return [
            'method' => count($methods) > 1 ? PaymentMethod::Split : PaymentMethod::from($methods[0]),
            'paid' => $paid,
            'change' => $change,
            'rows' => $rows,
        ];
    }
}
