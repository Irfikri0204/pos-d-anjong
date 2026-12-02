<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\PurchaseService;
use App\Services\ReturnService;
use App\Services\ShiftService;
use App\Services\StockAdjustmentService;
use App\Services\VoidService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * 30 hari transaksi demo (termasuk hari ini), dibuat lewat service yang sama dengan aplikasi
 * sehingga stok, kartu stok, kas shift, poin, dan laporan dijamin konsisten.
 */
class TransactionSeeder extends Seeder
{
    public const DAYS = 30;

    /** Peluang relatif kategori muncul di keranjang. */
    private const CATEGORY_WEIGHT = ['INS' => 6, 'MNM' => 6, 'SNK' => 5, 'SMB' => 4, 'BMB' => 3, 'SUS' => 2, 'PRW' => 1, 'RTG' => 1];

    private User $admin;

    private User $manager;

    private User $cashier;

    /** @var list<int> */
    private array $customerIds;

    /** ID produk, diulang sesuai bobot kategorinya. @var list<int> */
    private array $pool;

    /** Produk yang sengaja tidak di-restock agar notifikasi stok menipis terlihat. @var list<int> */
    private array $neverRestock;

    /** Stok awal tiap produk = target restock. @var Collection<int, float> */
    private Collection $targets;

    public function __construct(
        private ShiftService $shifts,
        private CheckoutService $checkout,
        private PurchaseService $purchases,
        private StockAdjustmentService $adjustments,
        private VoidService $voids,
        private ReturnService $returns,
    ) {}

    public function run(): void
    {
        mt_srand(20261124); // data demo selalu sama

        $realNow = Carbon::now();
        $previousTestNow = Carbon::getTestNow();

        $this->admin = User::where('email', 'admin@pos.test')->firstOrFail();
        $this->manager = User::where('email', 'manajer@pos.test')->firstOrFail();
        $this->cashier = User::where('email', 'kasir@pos.test')->firstOrFail();
        $this->customerIds = Customer::orderBy('id')->pluck('id')->all();
        $this->neverRestock = Product::lowStock()->pluck('id')->all();
        $this->targets = Product::pluck('stock', 'id')->map(fn ($s) => (float) $s);

        $codes = Category::pluck('code', 'id');
        $this->pool = Product::orderBy('id')->get(['id', 'category_id'])
            ->flatMap(fn (Product $p) => array_fill(0, self::CATEGORY_WEIGHT[$codes[$p->category_id]] ?? 1, $p->id))
            ->all();

        try {
            for ($daysAgo = self::DAYS - 1; $daysAgo >= 0; $daysAgo--) {
                $this->seedDay($realNow->copy()->subDays($daysAgo)->startOfDay(), $daysAgo, $realNow);
            }
        } finally {
            Carbon::setTestNow($previousTestNow);
        }
    }

    private function seedDay(Carbon $day, int $daysAgo, Carbon $realNow): void
    {
        $isToday = $daysAgo === 0;
        $open = $day->copy()->setTime(8, 0);
        $close = $isToday ? $realNow->copy()->subMinute()->min($day->copy()->setTime(20, 45)) : $day->copy()->setTime(20, 45);

        if ($close->lte($open)) {
            return; // hari ini toko belum buka
        }

        // Restock mingguan sebelum toko buka, dan satu kali stock opname.
        if ($daysAgo % 7 === 3) {
            $this->restock($day->copy()->setTime(7, 0));
        }
        if ($daysAgo === 10) {
            $this->stockOpname($day->copy()->setTime(7, 30));
        }

        // Hari Minggu dijaga Admin.
        $operator = $day->isSunday() ? $this->admin : $this->cashier;

        Carbon::setTestNow($open);
        $shift = $this->shifts->open($operator, 200000);

        $count = $day->isWeekend() ? mt_rand(16, 24) : mt_rand(9, 17);
        $span = $open->diffInMinutes($day->copy()->setTime(20, 45));
        $minutes = collect(range(1, $count))->map(fn () => mt_rand(5, (int) $span - 5))->sort()->values();

        $sales = [];
        foreach ($minutes as $minute) {
            $time = $open->copy()->addMinutes($minute)->addSeconds(mt_rand(0, 59));

            if ($time->gte($close)) {
                break;
            }

            Carbon::setTestNow($time);

            if ($sale = $this->sell($operator)) {
                $sales[] = $sale;
            }
        }

        Carbon::setTestNow($close);

        if (count($sales) > 4) {
            if ($daysAgo % 5 === 2) {
                $this->voids->void($sales[1], $this->manager, 'Salah input jumlah barang');
            }
            if ($daysAgo % 6 === 4) {
                $item = $sales[3]->items()->first();
                $this->returns->create($sales[3], [['sale_item_id' => $item->id, 'qty' => min(1, (float) $item->qty)]],
                    PaymentMethod::Cash, 'Kemasan rusak', $this->manager);
            }
        }

        // Shift hari ini dibiarkan terbuka agar layar kasir & dashboard kasir langsung bisa dicoba.
        if (! $isToday) {
            $expected = $this->shifts->summary($shift)['expected_cash'];
            $difference = [0, 0, 0, 0, -2000, 1000, -5000][mt_rand(0, 6)];
            $this->shifts->close($shift, $expected + $difference, $difference ? 'Selisih uang kembalian' : null);
        }
    }

    private function sell(User $operator): ?Sale
    {
        $picked = [];
        for ($i = 0, $n = mt_rand(1, 6); $i < $n; $i++) {
            $picked[] = $this->pool[mt_rand(0, count($this->pool) - 1)];
        }

        $items = [];
        $subtotal = 0.0;

        foreach (Product::with('unit')->whereIn('id', array_unique($picked))->orderBy('id')->get() as $product) {
            $price = (float) $product->selling_price;
            $qty = match (true) {
                $product->unit->allow_decimal => mt_rand(1, 6) / 2,       // 0,5 - 3 kg/liter
                $price <= 5000 => mt_rand(1, 5),
                $price <= 15000 => mt_rand(1, 2),
                default => 1,
            };

            if ($qty > (float) $product->stock) {
                continue;
            }

            $items[] = ['product_id' => $product->id, 'qty' => $qty];
            $subtotal += round($price * $qty);
        }

        if ($items === []) {
            return null;
        }

        // Sesekali ada potongan untuk belanja besar.
        $discount = $subtotal >= 75000 && mt_rand(1, 4) === 1 ? 5000 : 0;

        return $this->checkout->checkout($operator, [
            'items' => $items,
            'customer_id' => mt_rand(1, 100) <= 35 ? $this->customerIds[mt_rand(0, count($this->customerIds) - 1)] : null,
            'discount_type' => $discount ? 'nominal' : null,
            'discount_value' => $discount,
            'payments' => $this->payments($subtotal - $discount),
        ]);
    }

    private function payments(float $total): array
    {
        $roll = mt_rand(1, 100);

        if ($roll > 60 && $roll <= 85) {
            return [['method' => 'qris', 'amount' => $total, 'reference' => 'QR'.mt_rand(100000, 999999)]];
        }
        if ($roll > 85 && $roll <= 93) {
            return [['method' => 'debit', 'amount' => $total, 'reference' => (string) mt_rand(100000, 999999)]];
        }
        if ($roll > 93 && $roll <= 97) {
            return [['method' => 'transfer', 'amount' => $total, 'reference' => null]];
        }
        if ($roll > 97 && $total > 20000) {
            return [['method' => 'qris', 'amount' => 10000, 'reference' => null], ['method' => 'cash', 'amount' => $total - 10000]];
        }

        // Tunai: dibayar dengan pecahan bulat terdekat.
        $note = [1000, 5000, 10000, 50000][mt_rand(0, 3)];

        return [['method' => 'cash', 'amount' => ceil($total / $note) * $note]];
    }

    /**
     * Beli barang yang stoknya tinggal kurang dari setengah, dikelompokkan per supplier.
     */
    private function restock(Carbon $time): void
    {
        Carbon::setTestNow($time);

        $suppliers = Supplier::orderBy('id')->pluck('id')->all();

        Product::whereNotIn('id', $this->neverRestock)->orderBy('id')->get()
            ->filter(fn (Product $p) => (float) $p->stock < $this->targets[$p->id] / 2)
            ->groupBy(fn (Product $p) => $suppliers[$p->category_id % count($suppliers)])
            ->each(fn (Collection $products, int $supplierId) => $this->purchases->create([
                'supplier_id' => $supplierId,
                'purchase_date' => $time->toDateString(),
                'reference_number' => 'FK-'.$time->format('ymd').'-'.$supplierId,
                'items' => $products->map(fn (Product $p) => [
                    'product_id' => $p->id,
                    'qty' => ceil($this->targets[$p->id] - (float) $p->stock),
                    'cost_price' => (float) $p->cost_price,
                ])->values()->all(),
            ], $this->manager));
    }

    private function stockOpname(Carbon $time): void
    {
        Carbon::setTestNow($time);

        $items = Product::whereNotIn('id', $this->neverRestock)->where('stock', '>', 10)->orderBy('id')->limit(6)->get()->values()
            ->map(fn (Product $p, int $i) => [
                'product_id' => $p->id,
                'physical_stock' => (float) $p->stock - [0, 1, 0, 2, 0, 0][$i],
                'reason' => $i === 3 ? 'rusak' : 'stock_opname',
            ])->all();

        $this->adjustments->create($items, $this->manager, 'Stock opname rak depan (data demo)');
    }
}
