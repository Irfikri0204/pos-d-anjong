<x-app-layout title="Laporan">
    <x-slot name="header">
        <x-page-header title="Laporan" subtitle="Pilih laporan. Semuanya bisa difilter tanggal dan di-export ke Excel atau PDF." />
    </x-slot>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($types as $type)
            <a href="{{ route('reports.show', $type) }}" class="card card-body transition hover:border-primary-300 hover:bg-primary-50/40">
                <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary-50 text-primary-600">
                    <x-dynamic-component :component="$type->icon()" class="h-5 w-5" />
                </span>
                <h2 class="mt-3 font-semibold text-slate-800">{{ $type->label() }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $type->description() }}</p>
            </a>
        @endforeach
    </div>
</x-app-layout>
