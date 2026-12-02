<?php

namespace App\Livewire\Tables;

use App\Livewire\Concerns\WithDataTable;
use App\Models\User;
use App\Support\ActivityPresenter;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;

class ActivityLogTable extends Component
{
    use WithDataTable;

    #[Url(as: 'modul', except: '')]
    public string $filterModule = '';

    #[Url(as: 'user', except: '')]
    public string $filterUser = '';

    #[Url(as: 'dari', except: '')]
    public string $filterFrom = '';

    #[Url(as: 'sampai', except: '')]
    public string $filterTo = '';

    /** @var list<string> */
    protected array $sortable = ['created_at'];

    public function boot(): void
    {
        abort_unless(auth()->user()?->can('activity-log.view'), 403);
    }

    #[Computed]
    public function users()
    {
        return User::withTrashed()->orderBy('name')->get(['id', 'name']);
    }

    public function render(ActivityPresenter $presenter): View
    {
        [$field, $direction] = $this->sorting('created_at', 'desc');
        $term = trim($this->search);
        $date = fn (string $d) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);

        $activities = Activity::query()
            ->with(['subject', 'causer' => fn ($q) => $q->withTrashed()])
            // Nama produk/pelanggan tersimpan di data perubahan, nomor dokumen di deskripsi.
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('description', 'like', "%{$term}%")
                ->orWhereRaw('LOWER(CAST(attribute_changes AS CHAR)) LIKE ?', ['%'.mb_strtolower($term).'%'])))
            ->when(isset(ActivityPresenter::MODULES[$this->filterModule]), fn ($q) => $q->where('log_name', $this->filterModule))
            ->when($this->filterUser !== '', fn ($q) => $q->where('causer_type', 'user')->where('causer_id', (int) $this->filterUser))
            ->when($date($this->filterFrom), fn ($q) => $q->where('created_at', '>=', $this->filterFrom.' 00:00:00'))
            ->when($date($this->filterTo), fn ($q) => $q->where('created_at', '<=', $this->filterTo.' 23:59:59'))
            ->orderBy($field, $direction)
            ->orderBy('id', $direction)
            ->paginate($this->perPageValue());

        return view('livewire.tables.activity-log-table', compact('activities', 'presenter'));
    }
}
