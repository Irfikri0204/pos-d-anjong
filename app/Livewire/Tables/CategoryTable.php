<?php

namespace App\Livewire\Tables;

use App\Livewire\Concerns\WithDataTable;
use App\Models\Category;
use Illuminate\View\View;
use Livewire\Component;

class CategoryTable extends Component
{
    use WithDataTable;

    /** @var list<string> */
    protected array $sortable = ['name', 'code', 'products_count', 'created_at'];

    public function render(): View
    {
        [$field, $direction] = $this->sorting('name');
        $term = trim($this->search);

        $categories = Category::query()
            ->withCount('products')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhere('code', 'like', "%{$term}%")))
            ->orderBy($field, $direction)
            ->paginate($this->perPageValue());

        return view('livewire.tables.category-table', compact('categories'));
    }
}
