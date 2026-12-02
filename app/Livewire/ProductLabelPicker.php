<?php

namespace App\Livewire;

use App\Models\Product;
use Illuminate\View\View;
use Livewire\Component;

/**
 * Pilih produk + jumlah label sebelum mencetak PDF label barcode.
 */
class ProductLabelPicker extends Component
{
    public const MAX_PER_PRODUCT = 500;

    public string $search = '';

    /** product_id => jumlah label. @var array<int, int> */
    public array $items = [];

    /** @param  list<int>  $preselected */
    public function mount(array $preselected = []): void
    {
        Product::query()->whereIn('id', $preselected)->whereNotNull('barcode')->pluck('id')
            ->each(fn (int $id) => $this->items[$id] = 1);
    }

    public function add(int $productId): void
    {
        if (! Product::whereKey($productId)->whereNotNull('barcode')->exists()) {
            return;
        }

        $this->items[$productId] = min(self::MAX_PER_PRODUCT, ($this->items[$productId] ?? 0) + 1);
        $this->search = '';
    }

    /**
     * Enter di kotak pencarian: tambahkan hasil pertama (cocok untuk scan barcode).
     */
    public function addFirst(): void
    {
        $first = $this->results()->first();

        if ($first) {
            $this->add($first->id);
        } else {
            $this->dispatch('toast', message: 'Produk tidak ditemukan.', type: 'warning');
        }
    }

    public function remove(int $productId): void
    {
        unset($this->items[$productId]);
    }

    public function clear(): void
    {
        $this->items = [];
    }

    public function updatedItems(): void
    {
        foreach ($this->items as $id => $qty) {
            $this->items[$id] = max(1, min(self::MAX_PER_PRODUCT, (int) $qty));
        }
    }

    protected function results()
    {
        if (trim($this->search) === '') {
            return collect();
        }

        return Product::query()
            ->search($this->search)
            ->whereNotNull('barcode')
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'sku', 'barcode', 'selling_price']);
    }

    public function render(): View
    {
        $selected = Product::query()
            ->whereIn('id', array_keys($this->items))
            ->get(['id', 'name', 'sku', 'barcode', 'selling_price'])
            ->sortBy(fn (Product $p) => array_search($p->id, array_keys($this->items)));

        return view('livewire.product-label-picker', [
            'results' => $this->results(),
            'selected' => $selected,
            'totalLabels' => array_sum($this->items),
        ]);
    }
}
