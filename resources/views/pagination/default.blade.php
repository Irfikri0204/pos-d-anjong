<div class="flex flex-col items-center justify-between gap-3 text-sm text-slate-500 sm:flex-row">
    <p>
        @if ($paginator->total() > 0)
            Menampilkan <span class="font-medium text-slate-700">{{ $paginator->firstItem() }}</span>–<span class="font-medium text-slate-700">{{ $paginator->lastItem() }}</span>
            dari <span class="font-medium text-slate-700">{{ angka($paginator->total()) }}</span> data
        @else
            Tidak ada data
        @endif
    </p>

    @if ($paginator->hasPages())
        <nav class="flex items-center gap-1" aria-label="Navigasi halaman">
            @if ($paginator->onFirstPage())
                <span class="rounded-lg px-2.5 py-1.5 text-slate-300"><x-heroicon-m-chevron-left class="h-4 w-4" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="rounded-lg px-2.5 py-1.5 hover:bg-slate-100" title="Sebelumnya">
                    <x-heroicon-m-chevron-left class="h-4 w-4" />
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-slate-400">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="rounded-lg bg-primary-600 px-3 py-1.5 font-medium text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="rounded-lg px-3 py-1.5 hover:bg-slate-100">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="rounded-lg px-2.5 py-1.5 hover:bg-slate-100" title="Berikutnya">
                    <x-heroicon-m-chevron-right class="h-4 w-4" />
                </a>
            @else
                <span class="rounded-lg px-2.5 py-1.5 text-slate-300"><x-heroicon-m-chevron-right class="h-4 w-4" /></span>
            @endif
        </nav>
    @endif
</div>
