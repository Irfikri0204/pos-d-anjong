<x-app-layout title="Shift Kasir">
    <x-slot name="header">
        <x-page-header title="Shift Kasir" subtitle="Riwayat buka/tutup kas dan selisih kas.">
            <x-slot name="actions">
                @can('shifts.operate')
                    @if ($active = \App\Models\CashShift::where('user_id', auth()->id())->open()->first())
                        <a href="{{ route('shifts.show', $active) }}" class="btn-secondary">
                            <x-heroicon-o-clock class="h-4 w-4" /> Shift Saya (Terbuka)
                        </a>
                        <a href="{{ route('shifts.edit', $active) }}" class="btn-danger">
                            <x-heroicon-o-lock-closed class="h-4 w-4" /> Tutup Shift
                        </a>
                    @else
                        <a href="{{ route('shifts.create') }}" class="btn-primary">
                            <x-heroicon-o-lock-open class="h-4 w-4" /> Buka Shift
                        </a>
                    @endif
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    <livewire:tables.shift-table />
</x-app-layout>
