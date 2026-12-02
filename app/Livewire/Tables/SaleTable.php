<?php

namespace App\Livewire\Tables;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Livewire\Concerns\WithDataTable;
use App\Models\Sale;
use App\Models\User;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class SaleTable extends Component
{
    use WithDataTable;

    #[Url(as: 'dari', except: '')]
    public string $filterFrom = '';

    #[Url(as: 'sampai', except: '')]
    public string $filterTo = '';

    #[Url(as: 'kasir', except: '')]
    public string $filterUser = '';

    #[Url(as: 'metode', except: '')]
    public string $filterMethod = '';

    #[Url(as: 'status', except: '')]
    public string $filterStatus = '';

    /** @var list<string> */
    protected array $sortable = ['created_at', 'invoice_number', 'total'];

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasAnyPermission(['sales.view-own', 'sales.view-all']), 403);
    }

    #[Computed]
    public function canViewAll(): bool
    {
        return auth()->user()->can('sales.view-all');
    }

    #[Computed]
    public function cashiers()
    {
        return $this->canViewAll ? User::withTrashed()->whereHas('sales')->orderBy('name')->get(['id', 'name']) : collect();
    }

    public function render(): View
    {
        [$field, $direction] = $this->sorting('created_at', 'desc');
        $term = trim($this->search);
        $date = fn (string $d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

        $query = Sale::query()
            // Kasir hanya melihat transaksinya sendiri.
            ->when(! $this->canViewAll, fn ($q) => $q->where('user_id', auth()->id()))
            ->when($this->canViewAll && $this->filterUser !== '', fn ($q) => $q->where('user_id', (int) $this->filterUser))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('invoice_number', 'like', "%{$term}%")
                ->orWhereHas('customer', fn ($c) => $c->withTrashed()
                    ->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))))
            ->when($date($this->filterFrom), fn ($q) => $q->where('created_at', '>=', $this->filterFrom.' 00:00:00'))
            ->when($date($this->filterTo), fn ($q) => $q->where('created_at', '<=', $this->filterTo.' 23:59:59'))
            ->when(PaymentMethod::tryFrom($this->filterMethod), fn ($q, $method) => $method === PaymentMethod::Split
                ? $q->where('payment_method', $method)
                // Metode tunggal: termasuk transaksi split yang memakai metode tersebut.
                : $q->whereHas('payments', fn ($p) => $p->where('method', $method)))
            ->when(SaleStatus::tryFrom($this->filterStatus), fn ($q, $status) => $q->where('status', $status));

        $summary = (clone $query)->where('status', '!=', SaleStatus::Voided->value)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as total, COALESCE(SUM(returned_amount), 0) as returned')
            ->first();

        $sales = $query
            ->with(['cashier:id,name', 'customer:id,name,deleted_at'])
            ->orderBy($field, $direction)
            ->orderByDesc('id')
            ->paginate($this->perPageValue());

        return view('livewire.tables.sale-table', [
            'sales' => $sales,
            'summary' => $summary,
            'methods' => PaymentMethod::cases(),
            'statuses' => SaleStatus::cases(),
        ]);
    }
}
