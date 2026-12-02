<header class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-6">
    {{-- Toggle sidebar mobile --}}
    <button type="button" @click="mobileOpen = true" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" title="Buka menu">
        <x-heroicon-o-bars-3 class="h-6 w-6" />
    </button>

    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-semibold text-slate-800">{{ setting('store_name', config('app.name')) }}</p>
        <p class="hidden text-xs text-slate-500 sm:block">{{ tanggal(now(), false) }}</p>
    </div>

    @stack('topbar')

    @include('layouts.partials.shift-status')

    @include('layouts.partials.low-stock')

    {{-- Dropdown profil --}}
    <x-dropdown align="right" width="56">
        <x-slot name="trigger">
            <button type="button" class="flex items-center gap-3 rounded-lg px-2 py-1.5 hover:bg-slate-100">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-100 text-sm font-semibold text-primary-700">
                    {{ str(auth()->user()->name)->substr(0, 1)->upper() }}
                </span>
                <span class="hidden text-left sm:block">
                    <span class="block text-sm font-medium text-slate-800">{{ auth()->user()->name }}</span>
                    <span class="block text-xs text-slate-500">{{ auth()->user()->roleLabel() }}</span>
                </span>
                <x-heroicon-m-chevron-down class="hidden h-4 w-4 text-slate-400 sm:block" />
            </button>
        </x-slot>

        <x-slot name="content">
            <div class="border-b border-slate-100 px-4 py-2 sm:hidden">
                <p class="text-sm font-medium text-slate-800">{{ auth()->user()->name }}</p>
                <p class="text-xs text-slate-500">{{ auth()->user()->roleLabel() }}</p>
            </div>
            <x-dropdown-link :href="route('profile.edit')">
                <span class="flex items-center gap-2"><x-heroicon-o-user-circle class="h-4 w-4" /> Profil Saya</span>
            </x-dropdown-link>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                    <span class="flex items-center gap-2 text-red-600"><x-heroicon-o-arrow-right-on-rectangle class="h-4 w-4" /> Keluar</span>
                </x-dropdown-link>
            </form>
        </x-slot>
    </x-dropdown>
</header>
