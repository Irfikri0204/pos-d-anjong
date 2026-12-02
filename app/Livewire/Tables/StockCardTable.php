<?php

namespace App\Livewire\Tables;

use App\Livewire\Concerns\WithDataTable;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Pilih produk untuk melihat kartu stoknya.
 */
class StockCardTable extends Component
{
    use WithDataTable;

    #[Url(as: 'kategori', except: '')]
    public string $filterCategory = '';

    #[Url(as: 'stok', except: '')]
    public string $filterStock = '';

    /** @var list<string> */
    protected array $sortable = ['name', 'sku', 'stock', 'last_movement_at'];

    #[Computed]
    public function categories()
    {
        return Category::orderBy('name')->get(['id', 'name']);
    }

    public function render(): View
    {
        [$field, $direction] = $this->sorting('name');

        $products = Product::query()
            ->with(['category:id,name', 'unit:id,name'])
            ->withMax('stockMovements as last_movement_at', 'created_at')
            ->withCount('stockMovements')
            ->filter(['search' => $this->search, 'category' => $this->filterCategory, 'stock' => $this->filterStock])
            ->orderBy($field, $direction)
            ->paginate($this->perPageValue());

        return view('livewire.tables.stock-card-table', compact('products'));
    }
}
