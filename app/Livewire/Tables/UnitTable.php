<?php

namespace App\Livewire\Tables;

use App\Livewire\Concerns\WithDataTable;
use App\Models\Unit;
use Illuminate\View\View;
use Livewire\Component;

class UnitTable extends Component
{
    use WithDataTable;

    /** @var list<string> */
    protected array $sortable = ['name', 'allow_decimal', 'products_count'];

    public function render(): View
    {
        [$field, $direction] = $this->sorting('name');
        $term = trim($this->search);

        $units = Unit::query()
            ->withCount('products')
            ->when($term !== '', fn ($q) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy($field, $direction)
            ->paginate($this->perPageValue());

        return view('livewire.tables.unit-table', compact('units'));
    }
}
