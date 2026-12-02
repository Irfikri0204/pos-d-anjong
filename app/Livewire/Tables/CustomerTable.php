<?php

namespace App\Livewire\Tables;

use App\Livewire\Concerns\WithDataTable;
use App\Models\Customer;
use Illuminate\View\View;
use Livewire\Component;

class CustomerTable extends Component
{
    use WithDataTable;

    /** @var list<string> */
    protected array $sortable = ['name', 'phone', 'total_spent', 'points', 'created_at'];

    public function render(): View
    {
        [$field, $direction] = $this->sorting('name');

        $customers = Customer::query()
            ->withTotalSpent()
            ->search($this->search)
            ->orderBy($field, $direction)
            ->paginate($this->perPageValue());

        return view('livewire.tables.customer-table', compact('customers'));
    }
}
