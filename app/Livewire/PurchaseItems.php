<?php

namespace App\Livewire;

use App\Livewire\Concerns\SearchesProducts;
use App\Models\Product;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Daftar barang pada form pembelian. Nilai dikirim lewat form biasa (items[i][...])
 * lalu divalidasi PurchaseRequest; subtotal di sini hanya tampilan, server menghitung ulang.
 */
class PurchaseItems extends Component
{
    use SearchesProducts;

    /** @var list<array{product_id: int, qty: mixed, cost_price: mixed}> */
    public array $items = [];

    public function mount(array $oldItems = [], array $serverErrors = []): void
    {
        $this->serverErrors = $serverErrors;

        $this->items = collect($oldItems)
            ->filter(fn ($i) => is_numeric($i['product_id'] ?? null))
            ->map(fn ($i) => ['product_id' => (int) $i['product_id'], 'qty' => $i['qty'] ?? 1, 'cost_price' => $i['cost_price'] ?? 0])
            ->values()
            ->all();
    }

    protected function addProduct(Product $product): void
    {
        foreach ($this->items as $i => $item) {
            if ($item['product_id'] === $product->id) {
                $this->items[$i]['qty'] = (float) $item['qty'] + 1;

                return;
            }
        }

        $this->items[] = ['product_id' => $product->id, 'qty' => 1, 'cost_price' => (float) $product->cost_price];
    }

    public function remove(int $index): void
    {
        $this->clearItemErrors();
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function render(): View
    {
        $products = Product::withTrashed()
            ->with('unit:id,name,allow_decimal')
            ->whereIn('id', array_column($this->items, 'product_id'))
            ->get()
            ->keyBy('id');

        $total = collect($this->items)->sum(fn ($i) => (float) $i['qty'] * (float) $i['cost_price']);

        return view('livewire.purchase-items', [
            'results' => $this->searchResults(),
            'products' => $products,
            'total' => $total,
        ]);
    }
}
