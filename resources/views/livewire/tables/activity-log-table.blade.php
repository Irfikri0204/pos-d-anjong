<div class="card">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
        <x-table.search placeholder="Cari nama atau nomor dokumen..." />

        <select wire:model.live="filterModule" class="form-input w-auto">
            <option value="">Semua modul</option>
            @foreach (\App\Support\ActivityPresenter::MODULES as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterUser" class="form-input w-auto">
            <option value="">Semua user</option>
            @foreach ($this->users as $user)
                <option value="{{ $user->id }}">{{ $user->name }}</option>
            @endforeach
        </select>

        <div class="flex items-center gap-2 text-sm text-slate-500">
            <input type="date" wire:model.live="filterFrom" class="form-input w-auto" title="Dari tanggal">
            <span>s/d</span>
            <input type="date" wire:model.live="filterTo" class="form-input w-auto" title="Sampai tanggal">
        </div>

        @if ($search !== '' || $filterModule !== '' || $filterUser !== '' || $filterFrom !== '' || $filterTo !== '')
            <button type="button" wire:click="resetFilters" class="text-sm text-primary-600 hover:underline">Reset filter</button>
        @endif

        <div class="ml-auto"><x-table.per-page /></div>
    </div>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <x-table.sort field="created_at" :sort-field="$sortField" :sort-direction="$sortDirection">Waktu</x-table.sort>
                    <th>User</th>
                    <th>Modul</th>
                    <th>Aktivitas</th>
                </tr>
            </thead>
            <tbody wire:loading.class="opacity-60">
                @forelse ($activities as $activity)
                    @php
                        $changes = $presenter->changes($activity);
                    @endphp
                    <tr wire:key="activity-{{ $activity->id }}" class="align-top">
                        <td class="whitespace-nowrap">{{ tanggal($activity->created_at) }}</td>
                        <td class="whitespace-nowrap">{{ $activity->causer?->name ?? 'Sistem' }}</td>
                        <td><span class="badge-info whitespace-nowrap">{{ $presenter->module($activity) }}</span></td>
                        <td>
                            @if ($changes)
                                <details>
                                    <summary class="cursor-pointer font-medium text-slate-800">{{ $presenter->title($activity) }}</summary>
                                    <dl class="mt-2 space-y-1 text-xs">
                                        @foreach ($changes as $change)
                                            <div class="flex flex-wrap gap-x-2">
                                                <dt class="text-slate-500">{{ $change['label'] }}:</dt>
                                                <dd class="text-slate-700">
                                                    @if ($change['old'] !== null && $change['new'] !== null)
                                                        <span class="text-slate-400 line-through">{{ $change['old'] }}</span> → {{ $change['new'] }}
                                                    @else
                                                        {{ $change['new'] ?? $change['old'] }}
                                                    @endif
                                                </dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </details>
                            @else
                                <span class="font-medium text-slate-800">{{ $presenter->title($activity) }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="4" message="Belum ada aktivitas pada filter ini." />
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $activities->links() }}
</div>
