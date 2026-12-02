<?php

namespace App\Livewire\Tables;

use App\Livewire\Concerns\WithDataTable;
use App\Models\Supplier;
use Illuminate\View\View;
use Livewire\Component;

class SupplierTable extends Component
{
    use WithDataTable;

    /** @var list<string> */
    protected array $sortable = ['name', 'contact_person', 'purchases_count', 'created_at'];

    public function render(): View
    {
        [$field, $direction] = $this->sorting('name');
        $term = trim($this->search);

        $suppliers = Supplier::query()
            ->withCount('purchases')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhere('contact_person', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")))
            ->orderBy($field, $direction)
            ->paginate($this->perPageValue());

        return view('livewire.tables.supplier-table', compact('suppliers'));
    }
}
