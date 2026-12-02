<?php

namespace App\Livewire\Pos;

use App\Enums\DiscountType;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessException;
use App\Exceptions\InsufficientStockException;
use App\Http\Requests\CustomerRequest;
use App\Models\CashShift;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\CheckoutService;
use App\Services\HeldCartService;
use App\Support\CartCalculator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Layar kasir. Angka di layar dihitung dengan CartCalculator (rumus yang sama dengan server);
 * CheckoutService tetap menghitung ulang semuanya dari database saat bayar.
 */
class Terminal extends Component
{
    public const GRID_LIMIT = 48;

    public string $search = '';

    public string $categoryId = '';

    /** Keranjang, key "p{product_id}". @var array<string, array<string, mixed>> */
    public array $cart = [];

    public ?int $customerId = null;

    public ?string $discountType = null;

    public $discountValue = 0;

    public string $notes = '';

    /** payment | customer | quick-customer | item-discount | hold | held | success */
    public ?string $modal = null;

    // ---- Pembayaran
    public string $payMode = 'cash';

    public $cashAmount = '';

    public string $payReference = '';

    /** @var list<array{method: string, amount: mixed, reference: string}> */
    public array $splits = [];

    // ---- Diskon item
    public ?string $editKey = null;

    public ?string $editDiscountType = null;

    public $editDiscountValue = 0;

    // ---- Pelanggan
    public string $customerSearch = '';

    /** @var array{name: string, phone: string, address: string} */
    public array $newCustomer = ['name' => '', 'phone' => '', 'address' => ''];

    // ---- Hold
    public string $holdLabel = '';

    /** Produk yang stoknya kurang saat checkout terakhir. @var list<array<string, mixed>> */
    public array $stockProblems = [];

    public ?int $lastSaleId = null;

    public function boot(): void
    {
        // Berlaku juga untuk request update Livewire, bukan hanya saat halaman dibuka.
        abort_unless(auth()->user()?->can('pos.access'), 403);
    }

    // =================================================================== Keranjang

    public function add(int $productId): void
    {
        $product = Product::with('unit:id,name,allow_decimal')->active()->find($productId);

        if (! $product) {
            $this->toast('Produk tidak ditemukan atau nonaktif.', 'error');

            return;
        }

        $key = 'p'.$product->id;
        $current = (float) ($this->cart[$key]['qty'] ?? 0);

        if ($current + 1 > (float) $product->stock) {
            $this->toast((float) $product->stock <= 0 ? "Stok {$product->name} habis." : "Stok {$product->name} hanya ".qty($product->stock).'.', 'warning');
            $this->focusSearch();

            return;
        }

        if (isset($this->cart[$key])) {
            $this->cart[$key]['qty'] = $current + 1;
            // Pindahkan ke paling atas agar item yang baru di-scan terlihat.
            $this->cart = [$key => $this->cart[$key]] + $this->cart;
        } else {
            $this->cart = [$key => [
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'unit' => $product->unit->name,
                'allow_decimal' => $product->unit->allow_decimal,
                'price' => (float) $product->selling_price,
                'stock' => (float) $product->stock,
                'qty' => 1,
                'discount_type' => null,
                'discount_value' => 0,
            ]] + $this->cart;
        }

        $this->search = '';
        $this->stockProblems = [];
        $this->focusSearch();
    }

    /**
     * Enter di kotak pencarian: barcode/SKU cocok persis langsung masuk keranjang (scan).
     */
    public function scan(): void
    {
        $term = trim($this->search);

        if ($term === '') {
            return;
        }

        $exact = Product::active()->where(fn ($q) => $q->where('barcode', $term)->orWhere('sku', $term))->value('id');

        if ($exact) {
            $this->add($exact);

            return;
        }

        $matches = $this->productQuery()->limit(2)->pluck('id');

        match ($matches->count()) {
            0 => $this->toast("Produk \"{$term}\" tidak ditemukan.", 'warning'),
            1 => $this->add($matches->first()),
            default => $this->toast('Ada beberapa produk yang cocok, klik salah satu di daftar.', 'info'),
        };
    }

    public function increment(string $key): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }

        $next = (float) $this->cart[$key]['qty'] + 1;

        if ($next > (float) $this->cart[$key]['stock']) {
            $this->toast("Stok {$this->cart[$key]['name']} hanya ".qty($this->cart[$key]['stock']).'.', 'warning');

            return;
        }

        $this->cart[$key]['qty'] = $next;
    }

    public function decrement(string $key): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }

        $next = (float) $this->cart[$key]['qty'] - 1;

        if ($next <= 0) {
            $this->removeItem($key);
        } else {
            $this->cart[$key]['qty'] = $next;
        }
    }

    public function setQty(string $key, mixed $value): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }

        $qty = is_numeric($value) ? round((float) $value, 2) : 0;

        if ($qty <= 0) {
            $this->removeItem($key);

            return;
        }

        if (! $this->cart[$key]['allow_decimal'] && floor($qty) != $qty) {
            $qty = floor($qty) ?: 1;
            $this->toast("Satuan {$this->cart[$key]['unit']} tidak bisa pecahan, qty dibulatkan.", 'info');
        }

        if ($qty > (float) $this->cart[$key]['stock']) {
            $this->toast("Stok {$this->cart[$key]['name']} hanya ".qty($this->cart[$key]['stock']).'.', 'warning');
            $qty = (float) $this->cart[$key]['stock'];
        }

        $this->cart[$key]['qty'] = $qty;
        $this->focusSearch();
    }

    public function removeItem(string $key): void
    {
        unset($this->cart[$key]);
        $this->focusSearch();
    }

    public function clearCart(): void
    {
        $this->resetTransaction();
        $this->toast('Keranjang dikosongkan.', 'info');
    }

    // =================================================================== Diskon

    public function openItemDiscount(string $key): void
    {
        if (! isset($this->cart[$key])) {
            return;
        }

        $this->editKey = $key;
        $this->editDiscountType = $this->cart[$key]['discount_type'] ?? DiscountType::Nominal->value;
        $this->editDiscountValue = $this->cart[$key]['discount_value'] ?: '';
        $this->resetValidation();
        $this->modal = 'item-discount';
    }

    public function saveItemDiscount(): void
    {
        if (! $this->editKey || ! isset($this->cart[$this->editKey])) {
            $this->closeModal();

            return;
        }

        $line = $this->cart[$this->editKey];
        $gross = round($line['price'] * $line['qty']);

        $this->validate([
            'editDiscountType' => ['required', 'in:nominal,percent'],
            'editDiscountValue' => ['nullable', 'numeric', 'min:0', $this->editDiscountType === 'percent' ? 'max:100' : 'max:'.$gross],
        ], [
            'editDiscountValue.max' => $this->editDiscountType === 'percent' ? 'Diskon maksimal 100%.' : 'Diskon tidak boleh melebihi '.rupiah($gross).'.',
        ], ['editDiscountValue' => 'diskon', 'editDiscountType' => 'jenis diskon']);

        $value = (float) ($this->editDiscountValue ?: 0);
        $this->cart[$this->editKey]['discount_type'] = $value > 0 ? $this->editDiscountType : null;
        $this->cart[$this->editKey]['discount_value'] = $value;

        $this->closeModal();
    }

    public function updatedDiscountValue(): void
    {
        $value = is_numeric($this->discountValue) ? max(0, (float) $this->discountValue) : 0;

        if ($this->discountType === DiscountType::Percent->value) {
            $value = min(100, $value);
        }

        $this->discountValue = $value;
    }

    public function updatedDiscountType(): void
    {
        $this->updatedDiscountValue();
    }

    // =================================================================== Pelanggan

    public function openCustomer(): void
    {
        $this->customerSearch = '';
        $this->modal = 'customer';
    }

    public function selectCustomer(int $id): void
    {
        $customer = Customer::find($id);

        if ($customer) {
            $this->customerId = $customer->id;
            $this->toast("Pelanggan: {$customer->name}", 'success');
        }

        $this->closeModal();
    }

    public function removeCustomer(): void
    {
        $this->customerId = null;
        $this->focusSearch();
    }

    public function openQuickCustomer(): void
    {
        abort_unless(auth()->user()->can('customers.quick-create'), 403);

        $term = trim($this->customerSearch);
        $isPhone = (bool) preg_match('/^[+0-9\s-]+$/', $term);

        $this->newCustomer = ['name' => $isPhone ? '' : $term, 'phone' => $isPhone ? $term : '', 'address' => ''];
        $this->resetValidation();
        $this->modal = 'quick-customer';
    }

    public function saveQuickCustomer(): void
    {
        abort_unless(auth()->user()->can('customers.quick-create'), 403);

        $this->newCustomer['name'] = trim($this->newCustomer['name']);
        $this->newCustomer['phone'] = Customer::normalizePhone($this->newCustomer['phone']);

        $prefix = fn (array $items) => collect($items)->mapWithKeys(fn ($v, $k) => ["newCustomer.{$k}" => $v])->all();
        $request = new CustomerRequest;

        $validated = $this->validate(
            $prefix(CustomerRequest::rulesFor()),
            $prefix($request->messages()),
            $prefix($request->attributes()),
        )['newCustomer'];

        $customer = Customer::create($validated);
        $this->customerId = $customer->id;
        $this->toast("Pelanggan {$customer->name} ditambahkan.", 'success');
        $this->closeModal();
    }

    // =================================================================== Hold

    public function openHold(): void
    {
        if ($this->cart === []) {
            $this->toast('Keranjang kosong, tidak ada yang bisa ditahan.', 'warning');

            return;
        }

        $this->holdLabel = $this->customerId ? (string) Customer::whereKey($this->customerId)->value('name') : '';
        $this->modal = 'hold';
    }

    public function confirmHold(HeldCartService $held): void
    {
        try {
            $held->hold(auth()->user(), $this->payload(), $this->holdLabel, $this->totals['total']);
        } catch (BusinessException $e) {
            $this->toast($e->getMessage(), 'error');

            return;
        }

        $this->resetTransaction();
        $this->toast('Transaksi ditahan. Lanjutkan kapan saja dari tombol "Tertunda".', 'success');
    }

    public function openHeld(): void
    {
        $this->modal = 'held';
    }

    public function resume(int $id, HeldCartService $held): void
    {
        if ($this->cart !== []) {
            $this->toast('Selesaikan atau tahan keranjang saat ini terlebih dahulu.', 'warning');

            return;
        }

        try {
            $payload = $held->pull(auth()->user(), $id);
        } catch (BusinessException $e) {
            $this->toast($e->getMessage(), 'error');

            return;
        }

        $this->restorePayload($payload);
        $this->closeModal();
        $this->toast('Transaksi tertunda dilanjutkan. Harga & stok diperbarui sesuai data terbaru.', 'info');
    }

    public function discardHeld(int $id, HeldCartService $held): void
    {
        $held->discard(auth()->user(), $id);
        $this->toast('Transaksi tertunda dihapus.', 'info');
    }

    // =================================================================== Pembayaran

    public function openPayment(): void
    {
        if ($this->cart === []) {
            $this->toast('Keranjang masih kosong.', 'warning');
            $this->focusSearch();

            return;
        }

        $this->payMode = PaymentMethod::Cash->value;
        $this->cashAmount = '';
        $this->payReference = '';
        $this->splits = [
            ['method' => PaymentMethod::Cash->value, 'amount' => '', 'reference' => ''],
            ['method' => PaymentMethod::Qris->value, 'amount' => '', 'reference' => ''],
        ];
        $this->resetValidation();
        $this->modal = 'payment';
    }

    public function setPayMode(string $mode): void
    {
        if (in_array($mode, ['cash', 'qris', 'transfer', 'debit', 'split'], true)) {
            $this->payMode = $mode;
            $this->resetValidation();
        }
    }

    public function quickCash(float $amount): void
    {
        $this->payMode = PaymentMethod::Cash->value;
        $this->cashAmount = $amount;
    }

    public function addSplit(): void
    {
        if (count($this->splits) < 6) {
            $this->splits[] = ['method' => PaymentMethod::Qris->value, 'amount' => '', 'reference' => ''];
        }
    }

    public function removeSplit(int $index): void
    {
        unset($this->splits[$index]);
        $this->splits = array_values($this->splits);
    }

    /** Isi baris split dengan sisa tagihan. */
    public function fillSplit(int $index): void
    {
        if (! isset($this->splits[$index])) {
            return;
        }

        $others = collect($this->splits)->except($index)->sum(fn ($s) => (float) $s['amount']);
        $this->splits[$index]['amount'] = max(0, $this->totals['total'] - $others);
    }

    public function pay(CheckoutService $checkout): void
    {
        if ($this->cart === []) {
            $this->toast('Keranjang masih kosong.', 'warning');

            return;
        }

        $data = $this->payload() + ['payments' => $this->paymentsInput()];

        try {
            $sale = $checkout->checkout(auth()->user(), $data);
        } catch (InsufficientStockException $e) {
            $this->stockProblems = $e->problems;
            $this->refreshCart();
            $this->modal = null;
            $this->toast($e->getMessage(), 'error');

            return;
        } catch (BusinessException $e) {
            $this->addError('payment', $e->getMessage());

            return;
        }

        $this->resetTransaction();
        $this->lastSaleId = $sale->id;
        $this->modal = 'success';
    }

    public function newTransaction(): void
    {
        $this->lastSaleId = null;
        $this->closeModal();
    }

    public function closeModal(): void
    {
        $this->modal = null;
        $this->editKey = null;
        $this->resetValidation();
        $this->focusSearch();
    }

    // =================================================================== Data & helper

    #[Computed]
    public function totals(): array
    {
        return CartCalculator::calculate(
            $this->cart,
            $this->discountType,
            $this->discountValue,
            (bool) setting('tax_enabled'),
            (float) setting('tax_rate'),
        );
    }

    #[Computed]
    public function shift(): ?CashShift
    {
        return CashShift::where('user_id', auth()->id())->open()->first();
    }

    #[Computed]
    public function categories(): Collection
    {
        return Category::whereHas('products', fn ($q) => $q->active())->orderBy('name')->get(['id', 'name']);
    }

    public function paidTotal(): float
    {
        return round(collect($this->paymentsInput())->sum(fn ($p) => (float) $p['amount']), 2);
    }

    private function paymentsInput(): array
    {
        return match ($this->payMode) {
            'cash' => [['method' => 'cash', 'amount' => is_numeric($this->cashAmount) ? $this->cashAmount : 0, 'reference' => null]],
            'split' => collect($this->splits)->map(fn ($s) => [
                'method' => $s['method'],
                'amount' => is_numeric($s['amount']) ? $s['amount'] : 0,
                'reference' => $s['reference'] ?: null,
            ])->all(),
            default => [['method' => $this->payMode, 'amount' => $this->totals['total'], 'reference' => $this->payReference ?: null]],
        };
    }

    private function payload(): array
    {
        return [
            'items' => collect($this->cart)->map(fn ($l) => [
                'product_id' => $l['product_id'],
                'qty' => $l['qty'],
                'discount_type' => $l['discount_type'],
                'discount_value' => $l['discount_value'],
            ])->values()->all(),
            'customer_id' => $this->customerId,
            'discount_type' => (float) $this->discountValue > 0 ? $this->discountType : null,
            'discount_value' => (float) $this->discountValue,
            'notes' => trim($this->notes) ?: null,
        ];
    }

    private function restorePayload(array $payload): void
    {
        $products = Product::with('unit:id,name,allow_decimal')->active()
            ->whereIn('id', array_column($payload['items'] ?? [], 'product_id'))->get()->keyBy('id');

        $this->cart = [];
        $missing = 0;

        foreach ($payload['items'] ?? [] as $item) {
            $product = $products[$item['product_id']] ?? null;

            if (! $product) {
                $missing++;

                continue;
            }

            $this->cart['p'.$product->id] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'unit' => $product->unit->name,
                'allow_decimal' => $product->unit->allow_decimal,
                'price' => (float) $product->selling_price,
                'stock' => (float) $product->stock,
                'qty' => (float) $item['qty'],
                'discount_type' => $item['discount_type'] ?? null,
                'discount_value' => (float) ($item['discount_value'] ?? 0),
            ];
        }

        $this->customerId = isset($payload['customer_id']) && Customer::whereKey($payload['customer_id'])->exists() ? $payload['customer_id'] : null;
        $this->discountType = $payload['discount_type'] ?? null;
        $this->discountValue = $payload['discount_value'] ?? 0;
        $this->notes = $payload['notes'] ?? '';

        if ($missing) {
            $this->toast("{$missing} produk tidak lagi tersedia dan dikeluarkan dari keranjang.", 'warning');
        }
    }

    /**
     * Sinkronkan harga & stok di keranjang dengan database (harga bisa berubah selama transaksi berjalan).
     */
    private function refreshCart(): void
    {
        if ($this->cart === []) {
            return;
        }

        $products = Product::active()->whereIn('id', array_column($this->cart, 'product_id'))->get(['id', 'selling_price', 'stock'])->keyBy('id');

        foreach ($this->cart as $key => $line) {
            $product = $products[$line['product_id']] ?? null;

            if (! $product) {
                unset($this->cart[$key]);
                $this->toast("{$line['name']} tidak lagi tersedia dan dikeluarkan dari keranjang.", 'warning');

                continue;
            }

            $this->cart[$key]['price'] = (float) $product->selling_price;
            $this->cart[$key]['stock'] = (float) $product->stock;
        }

        unset($this->totals);
    }

    private function productQuery()
    {
        return Product::query()
            ->active()
            ->search($this->search)
            ->when($this->categoryId !== '', fn ($q) => $q->where('category_id', (int) $this->categoryId))
            ->orderBy('name');
    }

    private function resetTransaction(): void
    {
        $this->reset(['cart', 'customerId', 'discountType', 'discountValue', 'notes', 'search', 'stockProblems',
            'cashAmount', 'payReference', 'splits', 'holdLabel', 'editKey']);
        $this->modal = null;
        unset($this->totals);
        $this->focusSearch();
    }

    private function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('toast', message: $message, type: $type);
    }

    private function focusSearch(): void
    {
        $this->dispatch('pos-focus-search');
    }

    public function render(): View
    {
        $this->refreshCart();

        return view('livewire.pos.terminal', [
            'products' => $this->productQuery()->with('unit:id,name')->limit(self::GRID_LIMIT)
                ->get(['id', 'name', 'sku', 'barcode', 'selling_price', 'stock', 'min_stock', 'unit_id', 'image']),
            'customer' => $this->customerId ? Customer::find($this->customerId) : null,
            'customers' => $this->modal === 'customer'
                ? Customer::search($this->customerSearch)->orderBy('name')->limit(10)->get(['id', 'name', 'phone', 'points'])
                : collect(),
            'heldCarts' => app(HeldCartService::class)->listFor(auth()->user()),
            'lastSale' => $this->lastSaleId ? Sale::with('payments')->find($this->lastSaleId) : null,
            'payMethods' => PaymentMethod::payable(),
        ]);
    }
}
