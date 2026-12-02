<div class="card">
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 py-4">
        <x-table.search placeholder="Cari nama atau email..." />

        <select wire:model.live="filterRole" class="form-input w-auto">
            <option value="">Semua role</option>
            @foreach ($roles as $role)
                <option value="{{ $role->value }}">{{ $role->value }}</option>
            @endforeach
        </select>

        <select wire:model.live="filterStatus" class="form-input w-auto">
            <option value="">Semua status</option>
            <option value="aktif">Aktif</option>
            <option value="nonaktif">Nonaktif</option>
            <option value="dihapus">Terhapus</option>
        </select>

        <div class="ml-auto"><x-table.per-page /></div>
    </div>

    <div class="overflow-x-auto">
        <table class="table">
            <thead>
                <tr>
                    <x-table.sort field="name" :sort-field="$sortField" :sort-direction="$sortDirection">Nama</x-table.sort>
                    <x-table.sort field="email" :sort-field="$sortField" :sort-direction="$sortDirection">Email</x-table.sort>
                    <th>Role</th>
                    <th>Status</th>
                    <x-table.sort field="last_login_at" :sort-field="$sortField" :sort-direction="$sortDirection">Login Terakhir</x-table.sort>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody wire:loading.class="opacity-60">
                @forelse ($users as $user)
                    <tr wire:key="user-{{ $user->id }}">
                        <td class="font-medium text-slate-800">
                            {{ $user->name }}
                            @if ($user->id === auth()->id())
                                <span class="badge-muted ml-1">Anda</span>
                            @endif
                        </td>
                        <td>{{ $user->email }}</td>
                        <td><span class="badge-info">{{ $user->roleLabel() }}</span></td>
                        <td>
                            @if ($user->trashed())
                                <span class="badge-danger">Terhapus</span>
                            @elseif ($user->is_active)
                                <span class="badge-success">Aktif</span>
                            @else
                                <span class="badge-muted">Nonaktif</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap">{{ tanggal($user->last_login_at) }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($user->trashed())
                                    <form method="POST" action="{{ route('users.restore', $user->id) }}">
                                        @csrf
                                        <button type="submit" class="btn-secondary btn-sm"><x-heroicon-o-arrow-uturn-left class="h-4 w-4" /> Pulihkan</button>
                                    </form>
                                @else
                                    <a href="{{ route('users.edit', $user) }}" class="rounded-lg p-1.5 text-primary-600 hover:bg-primary-50" title="Ubah / reset password">
                                        <x-heroicon-o-pencil-square class="h-4 w-4" />
                                    </a>
                                    @if ($user->id !== auth()->id())
                                        <x-delete-button :action="route('users.destroy', $user)" title="Hapus user?"
                                                         message="{{ $user->name }} tidak akan bisa login lagi. Riwayat transaksinya tetap tersimpan, dan akun bisa dipulihkan." />
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-table.empty colspan="6" message="Tidak ada user yang cocok." />
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $users->links() }}
</div>
