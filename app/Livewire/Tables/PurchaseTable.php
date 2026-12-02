<?php

namespace App\Livewire\Tables;

use App\Livewire\Concerns\WithDataTable;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class PurchaseTable extends Component
{
    use WithDataTable;

    #[Url(as: 'supplier', except: '')]
    public string $filterSupplier = '';

    #[Url(as: 'dari', except: '')]
    public string $filterFrom = '';

    #[Url(as: 'sampai', except: '')]
    public string $filterTo = '';

    /** @var list<string> */
    protected array $sortable = ['purchase_number', 'purchase_date', 'total', 'items_count'];

    #[Computed]
    public function suppliers()
    {
        return Supplier::withTrashed()->orderBy('name')->get(['id', 'name']);
    }

    public function render(): View
    {
        [$field, $direction] = $this->sorting('purchase_date', 'desc');
        $term = trim($this->search);

        $query = Purchase::query()
            ->with(['supplier:id,name,deleted_at', 'user:id,name'])
            ->withCount('items')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('purchase_number', 'like', "%{$term}%")
                ->orWhere('reference_number', 'like', "%{$term}%")
                ->orWhereHas('supplier', fn ($s) => $s->withTrashed()->where('name', 'like', "%{$term}%"))))
            ->when($this->filterSupplier !== '', fn ($q) => $q->where('supplier_id', (int) $this->filterSupplier))
            ->when($this->validDate($this->filterFrom), fn ($q) => $q->whereDate('purchase_date', '>=', $this->filterFrom))
            ->when($this->validDate($this->filterTo), fn ($q) => $q->whereDate('purchase_date', '<=', $this->filterTo));

        $grandTotal = (clone $query)->sum('total');

        $purchases = $query->orderBy($field, $direction)->orderByDesc('id')->paginate($this->perPageValue());

        return view('livewire.tables.purchase-table', compact('purchases', 'grandTotal'));
    }

    private function validDate(string $date): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
    }
}
