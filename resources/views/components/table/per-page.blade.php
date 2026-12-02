<select wire:model.live="perPage" class="form-input w-auto" title="Baris per halaman">
    @foreach ([10, 15, 25, 50, 100] as $n)
        <option value="{{ $n }}">{{ $n }} / hal</option>
    @endforeach
</select>
