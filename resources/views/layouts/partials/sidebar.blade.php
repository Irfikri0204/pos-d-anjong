{{-- Overlay mobile --}}
<div x-cloak x-show="mobileOpen" x-transition.opacity @click="mobileOpen = false"
     class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"></div>

<aside :class="[mini ? 'lg:w-20' : 'lg:w-64', mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
       class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-primary-800 text-white transition-all duration-200 lg:sticky lg:top-0 lg:h-screen">

    {{-- Brand --}}
    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-white text-primary-800">
            @if (setting('store_logo'))
                <img src="{{ Storage::disk('public')->url(setting('store_logo')) }}" alt="" class="h-full w-full object-contain">
            @else
                <x-heroicon-s-building-storefront class="h-5 w-5" />
            @endif
        </div>
        <span x-show="!mini" class="truncate text-base font-semibold">
            {{ setting('store_name', config('app.name')) }}
        </span>
    </div>

    {{-- Menu --}}
    <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
        @foreach ($menuGroups as $group)
            <div>
                @if ($group['group'])
                    <p x-show="!mini" class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-primary-200/80">
                        {{ $group['group'] }}
                    </p>
                    <div x-cloak x-show="mini" class="mx-3 mb-2 hidden border-t border-white/10 lg:block"></div>
                @endif

                <ul class="space-y-1">
                    @foreach ($group['items'] as $item)
                        @php($active = request()->routeIs($item['active']))
                        <li>
                            <a href="{{ route($item['route']) }}"
                               title="{{ $item['label'] }}"
                               @class([
                                   'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition',
                                   'bg-primary-600 text-white shadow-sm' => $active,
                                   'text-primary-100 hover:bg-primary-700 hover:text-white' => ! $active,
                               ])
                               :class="mini && 'lg:justify-center'">
                                <x-dynamic-component :component="$item['icon']" class="h-5 w-5 shrink-0" />
                                <span x-show="!mini" class="truncate">{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    {{-- Tombol collapse (desktop) --}}
    <div class="hidden border-t border-white/10 p-3 lg:block">
        <button type="button" @click="collapsed = !collapsed"
                class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm text-primary-100 hover:bg-primary-700 hover:text-white"
                :class="collapsed && 'justify-center'"
                :title="collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar'">
            <x-heroicon-o-chevron-double-left class="h-5 w-5 shrink-0 transition-transform" ::class="collapsed && 'rotate-180'" />
            <span x-show="!mini">Ciutkan</span>
        </button>
    </div>
</aside>
