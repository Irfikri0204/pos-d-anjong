<?php

namespace App\Livewire\Concerns;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Kotak cari / scan produk untuk form berisi daftar item.
 * Komponen pemakai wajib mengimplementasikan addProduct(Product $product).
 */
trait SearchesProducts
{
    public string $search = '';

    /**
     * Error validasi dari request sebelumnya (FormRequest + redirect back).
     * Komponen Livewire tidak otomatis membaca error bag session, jadi diteruskan dari parent.
     *
     * @var array<string, list<string>>
     */
    public array $serverErrors = [];

    abstract protected function addProduct(Product $product): void;

    public function serverError(string $key): ?string
    {
        return $this->serverErrors[$key][0] ?? null;
    }

    /** Index baris berubah saat item ditambah/dihapus, jadi error lama tidak lagi relevan. */
    protected function clearItemErrors(): void
    {
        $this->serverErrors = array_filter($this->serverErrors, fn ($k) => ! str_starts_with($k, 'items'), ARRAY_FILTER_USE_KEY);
    }

    public function add(int $productId): void
    {
        $product = Product::with('unit:id,name,allow_decimal')->find($productId);

        if ($product) {
            $this->clearItemErrors();
            $this->addProduct($product);
            $this->search = '';
            $this->dispatch('item-added', id: $product->id);
        }
    }

    /**
     * Enter di kotak pencarian: barcode/SKU yang cocok persis didahulukan, lalu hasil pertama.
     */
    public function addFirst(): void
    {
        $term = trim($this->search);

        $exact = $term === '' ? null : Product::query()
            ->where(fn ($q) => $q->where('barcode', $term)->orWhere('sku', $term))
            ->value('id');

        $id = $exact ?? $this->searchResults()->first()?->id;

        if ($id) {
            $this->add($id);
        } else {
            $this->dispatch('toast', message: "Produk \"{$term}\" tidak ditemukan.", type: 'warning');
        }
    }

    protected function searchResults(): Collection
    {
        if (trim($this->search) === '') {
            return collect();
        }

        return Product::query()
            ->with('unit:id,name')
            ->search($this->search)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'sku', 'barcode', 'stock', 'cost_price', 'unit_id', 'is_active']);
    }
}
