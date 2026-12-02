<x-app-layout title="Tutup Shift">
    <x-slot name="header">
        <x-page-header title="Tutup Shift" :subtitle="$shift->user->name.' · dibuka '.tanggal($shift->opened_at)" :back="route('shifts.show', $shift)" />
    </x-slot>

    <div class="grid max-w-5xl gap-6 lg:grid-cols-2">
        @include('shifts.partials.summary')

        <form method="POST" action="{{ route('shifts.update', $shift) }}" class="card h-fit"
              x-data="{ actual: @js(old('actual_cash', '')), expected: {{ $summary['expected_cash'] }}, busy: false,
                        get diff() { return this.actual === '' ? null : Number(this.actual) - this.expected } }"
              x-on:submit="busy = true"
              data-confirm="Shift akan ditutup dan tidak bisa dibuka kembali. Lanjutkan?" data-confirm-title="Tutup shift?" data-confirm-button="Ya, tutup shift">
            @csrf
            @method('PUT')
            <div class="card-body space-y-5">
                @if ($heldCarts > 0)
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-700">
                        Masih ada {{ $heldCarts }} transaksi tertunda. Transaksi tersebut tetap tersimpan dan bisa dilanjutkan di shift berikutnya.
                    </p>
                @endif

                <x-form.field name="actual_cash" label="Kas Aktual di Laci (Rp)" required hint="Hitung semua uang tunai di laci, termasuk modal awal.">
                    <input id="actual_cash" name="actual_cash" type="number" min="0" step="any" required autofocus inputmode="numeric"
                           x-model="actual" class="form-input h-12 text-right text-xl font-semibold" placeholder="0">
                </x-form.field>

                <div class="rounded-lg bg-slate-50 px-4 py-3 text-sm" x-show="diff !== null" x-cloak>
                    <span class="text-slate-500">Selisih: </span>
                    <span class="font-bold"
                          :class="diff === 0 ? 'text-green-600' : (diff > 0 ? 'text-amber-600' : 'text-red-600')"
                          x-text="(diff < 0 ? '-Rp ' : 'Rp ') + Math.abs(Math.round(diff)).toLocaleString('id-ID') + (diff === 0 ? ' (sesuai)' : (diff > 0 ? ' (lebih)' : ' (kurang)'))"></span>
                </div>

                <x-form.field name="closing_note" label="Catatan" hint="Jelaskan bila ada selisih kas.">
                    <textarea id="closing_note" name="closing_note" rows="3" maxlength="500" class="form-input">{{ old('closing_note') }}</textarea>
                </x-form.field>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-200 px-5 py-4">
                <a href="{{ route('shifts.show', $shift) }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-danger" :disabled="busy"><x-heroicon-o-lock-closed class="h-4 w-4" /> Tutup Shift</button>
            </div>
        </form>
    </div>
</x-app-layout>
