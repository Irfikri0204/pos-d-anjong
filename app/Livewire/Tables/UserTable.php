<?php

namespace App\Livewire\Tables;

use App\Enums\Role;
use App\Livewire\Concerns\WithDataTable;
use App\Models\User;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class UserTable extends Component
{
    use WithDataTable;

    #[Url(as: 'role', except: '')]
    public string $filterRole = '';

    /** aktif | nonaktif | dihapus */
    #[Url(as: 'status', except: '')]
    public string $filterStatus = '';

    /** @var list<string> */
    protected array $sortable = ['name', 'email', 'last_login_at'];

    public function boot(): void
    {
        abort_unless(auth()->user()?->can('users.manage'), 403);
    }

    public function render(): View
    {
        [$field, $direction] = $this->sorting('name');
        $term = trim($this->search);

        $users = User::query()
            ->with('roles')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->when(Role::tryFrom($this->filterRole), fn ($q, $role) => $q->whereHas('roles', fn ($r) => $r->where('name', $role->value)))
            ->when($this->filterStatus === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($this->filterStatus === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->when($this->filterStatus === 'dihapus', fn ($q) => $q->onlyTrashed())
            ->orderBy($field, $direction)
            ->paginate($this->perPageValue());

        return view('livewire.tables.user-table', ['users' => $users, 'roles' => Role::cases()]);
    }
}
