<?php

namespace App\Livewire;

use App\Enums\AdjustmentReason;
use App\Livewire\Concerns\SearchesProducts;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Daftar produk pada form penyesuaian stok (stock opname).
 * Stok sistem di layar hanya informasi; selisih final dihitung server saat disimpan.
 */
class StockAdjustmentItems extends Component
{
    use SearchesProducts;

    public const MAX_ITEMS = 500;

    /** @var list<array{product_id: int, physical_stock: mixed, reason: string}> */
    public array $items = [];

    /** Alasan default untuk baris baru. */
    public string $defaultReason = 'stock_opname';

    public string $categoryToLoad = '';

    public function mount(array $oldItems = [], array $serverErrors = [], array $preselected = []): void
    {
        $this->serverErrors = $serverErrors;

        $this->items = collect($oldItems)
            ->filter(fn ($i) => is_numeric($i['product_id'] ?? null))
            ->map(fn ($i) => [
                'product_id' => (int) $i['product_id'],
                'physical_stock' => $i['physical_stock'] ?? '',
                'reason' => $i['reason'] ?? $this->defaultReason,
            ])
            ->values()
            ->all();

        if ($this->items === []) {
            Product::with('unit:id,name,allow_decimal')->whereIn('id', $preselected)->get()->each(fn ($p) => $this->addProduct($p));
        }
    }

    protected function addProduct(Product $product): void
    {
        if (in_array($product->id, array_column($this->items, 'product_id'), true)) {
            $this->dispatch('toast', message: "{$product->name} sudah ada di daftar.", type: 'info');

            return;
        }

        if (count($this->items) >= self::MAX_ITEMS) {
            $this->dispatch('toast', message: 'Maksimal '.self::MAX_ITEMS.' produk per penyesuaian.', type: 'warning');

            return;
        }

        // Stok fisik default = stok sistem, kasir/staf tinggal mengubah yang berbeda.
        $this->items[] = ['product_id' => $product->id, 'physical_stock' => (float) $product->stock, 'reason' => $this->defaultReason];
    }

    /**
     * Stock opname per kategori: muat semua produk aktif dalam satu kategori.
     */
    public function loadCategory(): void
    {
        if ($this->categoryToLoad === '') {
            return;
        }

        $before = count($this->items);

        Product::with('unit:id,name,allow_decimal')
            ->active()
            ->where('category_id', (int) $this->categoryToLoad)
            ->orderBy('name')
            ->get()
            ->each(function (Product $p) {
                if (! in_array($p->id, array_column($this->items, 'product_id'), true) && count($this->items) < self::MAX_ITEMS) {
                    $this->items[] = ['product_id' => $p->id, 'physical_stock' => (float) $p->stock, 'reason' => $this->defaultReason];
                }
            });

        $this->clearItemErrors();
        $this->dispatch('toast', message: (count($this->items) - $before).' produk ditambahkan ke daftar.', type: 'success');
        $this->categoryToLoad = '';
    }

    public function applyReasonToAll(): void
    {
        foreach ($this->items as $i => $item) {
            $this->items[$i]['reason'] = $this->defaultReason;
        }
    }

    public function remove(int $index): void
    {
        $this->clearItemErrors();
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function clear(): void
    {
        $this->clearItemErrors();
        $this->items = [];
    }

    public function render(): View
    {
        $products = Product::with('unit:id,name,allow_decimal')
            ->whereIn('id', array_column($this->items, 'product_id'))
            ->get()
            ->keyBy('id');

        $changed = collect($this->items)->filter(function ($item) use ($products) {
            $product = $products[$item['product_id']] ?? null;

            return $product && is_numeric($item['physical_stock']) && round((float) $item['physical_stock'] - (float) $product->stock, 2) != 0;
        })->count();

        return view('livewire.stock-adjustment-items', [
            'results' => $this->searchResults(),
            'products' => $products,
            'reasons' => AdjustmentReason::cases(),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'changed' => $changed,
        ]);
    }
}
