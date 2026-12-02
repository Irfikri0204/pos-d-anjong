<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Fitur tabel standar: pencarian, sorting, jumlah baris per halaman, pagination.
 * Komponen wajib mendefinisikan $sortable (daftar kolom yang boleh di-sort).
 */
trait WithDataTable
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'sort', except: '')]
    public string $sortField = '';

    #[Url(as: 'dir', except: 'asc')]
    public string $sortDirection = 'asc';

    #[Url(as: 'per', except: 15)]
    public int $perPage = 15;

    public function paginationView(): string
    {
        return 'livewire.partials.pagination';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'filter')) {
            $this->resetPage();
        }
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, $this->sortable, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    /**
     * Kolom & arah sort yang aman (hanya dari whitelist).
     *
     * @return array{0: string, 1: string}
     */
    protected function sorting(string $defaultField, string $defaultDirection = 'asc'): array
    {
        $field = in_array($this->sortField, $this->sortable, true) ? $this->sortField : $defaultField;
        $direction = in_array($this->sortField, $this->sortable, true)
            ? ($this->sortDirection === 'desc' ? 'desc' : 'asc')
            : $defaultDirection;

        return [$field, $direction];
    }

    protected function perPageValue(): int
    {
        return in_array($this->perPage, [10, 15, 25, 50, 100], true) ? $this->perPage : 15;
    }

    public function resetFilters(): void
    {
        foreach (get_object_vars($this) as $property => $value) {
            if (str_starts_with($property, 'filter')) {
                $this->reset($property);
            }
        }

        $this->reset('search');
        $this->resetPage();
    }
}
