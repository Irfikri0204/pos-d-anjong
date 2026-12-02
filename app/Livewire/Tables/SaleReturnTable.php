<?php

namespace App\Livewire\Tables;

use App\Enums\PaymentMethod;
use App\Livewire\Concerns\WithDataTable;
use App\Models\SaleReturn;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class SaleReturnTable extends Component
{
    use WithDataTable;

    #[Url(as: 'dari', except: '')]
    public string $filterFrom = '';

    #[Url(as: 'sampai', except: '')]
    public string $filterTo = '';

    #[Url(as: 'metode', except: '')]
    public string $filterMethod = '';

    /** @var list<string> */
    protected array $sortable = ['created_at', 'return_number', 'refund_amount'];

    public function boot(): void
    {
        abort_unless(auth()->user()?->can('sales.return'), 403);
    }

    public function render(): View
    {
        [$field, $direction] = $this->sorting('created_at', 'desc');
        $term = trim($this->search);
        $date = fn (string $d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

        $query = SaleReturn::query()
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('return_number', 'like', "%{$term}%")
                ->orWhereHas('sale', fn ($s) => $s->where('invoice_number', 'like', "%{$term}%"))))
            ->when($date($this->filterFrom), fn ($q) => $q->where('created_at', '>=', $this->filterFrom.' 00:00:00'))
            ->when($date($this->filterTo), fn ($q) => $q->where('created_at', '<=', $this->filterTo.' 23:59:59'))
            ->when(PaymentMethod::tryFrom($this->filterMethod), fn ($q, $m) => $q->where('refund_method', $m));

        $totalRefund = (clone $query)->sum('refund_amount');

        $returns = $query->with(['sale:id,invoice_number', 'user:id,name'])->withCount('items')
            ->orderBy($field, $direction)->orderByDesc('id')
            ->paginate($this->perPageValue());

        return view('livewire.tables.sale-return-table', [
            'returns' => $returns,
            'totalRefund' => $totalRefund,
            'methods' => PaymentMethod::payable(),
        ]);
    }
}
