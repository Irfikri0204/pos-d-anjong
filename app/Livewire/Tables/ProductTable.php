<?php

namespace App\Livewire\Tables;

use App\Livewire\Concerns\WithDataTable;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class ProductTable extends Component
{
    use WithDataTable;

    #[Url(as: 'kategori', except: '')]
    public string $filterCategory = '';

    /** aktif | nonaktif | dihapus */
    #[Url(as: 'status', except: '')]
    public string $filterStatus = '';

    /** menipis | habis */
    #[Url(as: 'stok', except: '')]
    public string $filterStock = '';

    /** ID produk yang dicentang untuk cetak label. @var list<int> */
    public array $selected = [];

    /** @var list<string> */
    protected array $sortable = ['name', 'sku', 'cost_price', 'selling_price', 'stock', 'created_at'];

    #[Computed]
    public function categories()
    {
        return Category::orderBy('name')->get(['id', 'name']);
    }

    public function clearSelection(): void
    {
        $this->selected = [];
    }

    /**
     * Filter aktif dalam format query string (dipakai juga untuk link export Excel).
     */
    public function filters(): array
    {
        $status = $this->filterStatus;

        // Produk terhapus hanya boleh dilihat oleh yang berhak menghapus/memulihkan.
        if ($status === 'dihapus' && ! auth()->user()->can('master-data.delete')) {
            $status = '';
        }

        return array_filter([
            'search' => trim($this->search),
            'category' => $this->filterCategory,
            'status' => $status,
            'stock' => $this->filterStock,
        ], fn ($v) => $v !== '');
    }

    public function render(): View
    {
        [$field, $direction] = $this->sorting('name');
        $filters = $this->filters();

        $products = Product::query()
            ->with(['category:id,name', 'unit:id,name,allow_decimal'])
            ->filter($filters)
            ->orderBy($field, $direction)
            ->paginate($this->perPageValue());

        return view('livewire.tables.product-table', [
            'products' => $products,
            'filters' => $filters,
            'showingTrashed' => ($filters['status'] ?? null) === 'dihapus',
        ]);
    }
}
