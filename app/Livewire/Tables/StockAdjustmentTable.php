<?php

namespace App\Livewire\Tables;

use App\Enums\AdjustmentReason;
use App\Livewire\Concerns\WithDataTable;
use App\Models\StockAdjustment;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class StockAdjustmentTable extends Component
{
    use WithDataTable;

    #[Url(as: 'alasan', except: '')]
    public string $filterReason = '';

    /** naik | turun | sama */
    #[Url(as: 'selisih', except: '')]
    public string $filterDifference = '';

    #[Url(as: 'dari', except: '')]
    public string $filterFrom = '';

    #[Url(as: 'sampai', except: '')]
    public string $filterTo = '';

    /** @var list<string> */
    protected array $sortable = ['created_at', 'adjustment_number', 'difference'];

    public function render(): View
    {
        [$field, $direction] = $this->sorting('created_at', 'desc');
        $term = trim($this->search);
        $date = fn (string $d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

        $adjustments = StockAdjustment::query()
            ->with(['product' => fn ($q) => $q->select('id', 'name', 'sku', 'unit_id', 'deleted_at')->with('unit:id,name'), 'user:id,name'])
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('adjustment_number', 'like', "%{$term}%")
                ->orWhereHas('product', fn ($p) => $p->withTrashed()->search($term))))
            ->when(AdjustmentReason::tryFrom($this->filterReason), fn ($q, $reason) => $q->where('reason', $reason))
            ->when($this->filterDifference === 'naik', fn ($q) => $q->where('difference', '>', 0))
            ->when($this->filterDifference === 'turun', fn ($q) => $q->where('difference', '<', 0))
            ->when($this->filterDifference === 'sama', fn ($q) => $q->where('difference', 0))
            ->when($date($this->filterFrom), fn ($q) => $q->whereDate('created_at', '>=', $this->filterFrom))
            ->when($date($this->filterTo), fn ($q) => $q->whereDate('created_at', '<=', $this->filterTo))
            ->orderBy($field, $direction)
            ->orderByDesc('id')
            ->paginate($this->perPageValue());

        return view('livewire.tables.stock-adjustment-table', [
            'adjustments' => $adjustments,
            'reasons' => AdjustmentReason::cases(),
        ]);
    }
}
