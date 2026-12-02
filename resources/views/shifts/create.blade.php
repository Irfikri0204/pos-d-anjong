<x-app-layout title="Buka Shift">
    <x-slot name="header">
        <x-page-header title="Buka Shift" subtitle="Hitung uang di laci kas lalu masukkan sebagai modal awal." :back="route('shifts.index')" />
    </x-slot>

    <form method="POST" action="{{ route('shifts.store') }}" class="card max-w-lg" x-data="{ busy: false }" x-on:submit="busy = true">
        @csrf
        <div class="card-body space-y-5">
            <div class="flex items-center gap-3 rounded-lg bg-primary-50 px-4 py-3 text-sm text-primary-800">
                <x-heroicon-o-user-circle class="h-8 w-8 shrink-0" />
                <div>
                    <p class="font-semibold">{{ auth()->user()->name }}</p>
                    <p>{{ now()->translatedFormat('l, j F Y · H:i') }}</p>
                </div>
            </div>

            <x-form.field name="opening_cash" label="Modal Awal Kas (Rp)" required
                          :hint="$lastClosing !== null ? 'Kas aktual saat tutup shift terakhir: '.rupiah($lastClosing) : null">
                <input id="opening_cash" name="opening_cash" type="number" min="0" step="any" required autofocus inputmode="numeric"
                       value="{{ old('opening_cash', $lastClosing !== null ? (float) $lastClosing : '') }}"
                       class="form-input h-12 text-right text-xl font-semibold" placeholder="0">
            </x-form.field>

            <x-form.field name="opening_note" label="Catatan">
                <input id="opening_note" name="opening_note" type="text" maxlength="500" value="{{ old('opening_note') }}" class="form-input" placeholder="Opsional">
            </x-form.field>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
            <a href="{{ route('shifts.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary" :disabled="busy">
                <x-heroicon-o-lock-open class="h-4 w-4" /> Buka Shift & Mulai Jualan
            </button>
        </div>
    </form>
</x-app-layout>
