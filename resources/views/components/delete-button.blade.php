@props(['action', 'message' => 'Data yang dihapus tidak dapat dikembalikan.', 'title' => 'Hapus data?', 'label' => null])

<form method="POST" action="{{ $action }}" class="inline"
      data-confirm="{{ $message }}" data-confirm-title="{{ $title }}" data-confirm-button="Ya, hapus">
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->merge(['class' => $label ? 'btn-danger' : 'rounded-lg p-1.5 text-red-600 hover:bg-red-50']) }} title="Hapus">
        <x-heroicon-o-trash class="h-4 w-4" />
        @if ($label)
            <span>{{ $label }}</span>
        @endif
    </button>
</form>
