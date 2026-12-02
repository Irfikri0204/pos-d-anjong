<?php

namespace App\Livewire\Tables;

use App\Enums\ShiftStatus;
use App\Livewire\Concerns\WithDataTable;
use App\Models\CashShift;
use App\Models\User;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class ShiftTable extends Component
{
    use WithDataTable;

    #[Url(as: 'status', except: '')]
    public string $filterStatus = '';

    #[Url(as: 'kasir', except: '')]
    public string $filterUser = '';

    #[Url(as: 'dari', except: '')]
    public string $filterFrom = '';

    #[Url(as: 'sampai', except: '')]
    public string $filterTo = '';

    /** @var list<string> */
    protected array $sortable = ['opened_at', 'closed_at', 'opening_cash', 'difference'];

    public function boot(): void
    {
        abort_unless(auth()->user()?->hasAnyPermission(['shifts.operate', 'shifts.view-all']), 403);
    }

    #[Computed]
    public function canViewAll(): bool
    {
        return auth()->user()->can('shifts.view-all');
    }

    #[Computed]
    public function cashiers()
    {
        return $this->canViewAll
            ? User::withTrashed()->whereHas('cashShifts')->orderBy('name')->get(['id', 'name'])
            : collect();
    }

    public function render(): View
    {
        [$field, $direction] = $this->sorting('opened_at', 'desc');
        $date = fn (string $d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

        $shifts = CashShift::query()
            ->with('user:id,name')
            ->withCount(['sales as transactions_count' => fn ($q) => $q->valid()])
            ->withSum(['sales as sales_total' => fn ($q) => $q->valid()], 'total')
            // Kasir hanya melihat shift miliknya sendiri.
            ->when(! $this->canViewAll, fn ($q) => $q->where('user_id', auth()->id()))
            ->when($this->canViewAll && $this->filterUser !== '', fn ($q) => $q->where('user_id', (int) $this->filterUser))
            ->when(ShiftStatus::tryFrom($this->filterStatus), fn ($q, $status) => $q->where('status', $status))
            ->when($date($this->filterFrom), fn ($q) => $q->whereDate('opened_at', '>=', $this->filterFrom))
            ->when($date($this->filterTo), fn ($q) => $q->whereDate('opened_at', '<=', $this->filterTo))
            ->orderBy($field, $direction)
            ->orderByDesc('id')
            ->paginate($this->perPageValue());

        return view('livewire.tables.shift-table', compact('shifts'));
    }
}
