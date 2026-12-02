{{-- Notifikasi stok menipis (data dari view composer di AppServiceProvider). --}}
@if ($lowStock)
    <x-dropdown align="right" width="w-80">
        <x-slot name="trigger">
            <button type="button" class="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100"
                    title="{{ $lowStock['count'] ? $lowStock['count'].' produk stok menipis' : 'Tidak ada stok menipis' }}">
                <x-heroicon-o-bell class="h-6 w-6" />
                @if ($lowStock['count'])
                    <span class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">
                        {{ $lowStock['count'] > 99 ? '99+' : $lowStock['count'] }}
                    </span>
                @endif
            </button>
        </x-slot>

        <x-slot name="content">
            <div class="border-b border-slate-100 px-4 py-3">
                <p class="text-sm font-semibold text-slate-800">Stok Menipis</p>
                <p class="text-xs text-slate-500">{{ $lowStock['count'] }} produk aktif di bawah / sama dengan stok minimum</p>
            </div>
            <div class="max-h-80 overflow-y-auto">
                @forelse ($lowStock['items'] as $item)
                    <a href="{{ $lowStock['itemRoute'] ? route($lowStock['itemRoute'], $item) : '#' }}"
                       class="flex items-center justify-between gap-3 px-4 py-2.5 text-sm hover:bg-slate-50">
                        <span class="min-w-0">
                            <span class="block truncate font-medium text-slate-700">{{ $item->name }}</span>
                            <span class="block text-xs text-slate-500">Min. {{ qty($item->min_stock) }} {{ $item->unit->name }}</span>
                        </span>
                        <span @class(['shrink-0 font-semibold', 'text-red-600' => $item->stock <= 0, 'text-amber-600' => $item->stock > 0])>
                            {{ $item->stock <= 0 ? 'Habis' : qty($item->stock) }}
                        </span>
                    </a>
                @empty
                    <p class="px-4 py-6 text-center text-sm text-slate-500">Semua stok aman 👍</p>
                @endforelse
            </div>
            @if ($lowStock['count'] && $lowStock['listUrl'])
                <a href="{{ $lowStock['listUrl'] }}" class="block border-t border-slate-100 px-4 py-2.5 text-center text-sm font-medium text-primary-600 hover:bg-primary-50">
                    Lihat semua
                </a>
            @endif
        </x-slot>
    </x-dropdown>
@endif
