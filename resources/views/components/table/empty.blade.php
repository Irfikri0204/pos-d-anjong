@props(['colspan' => 1, 'message' => 'Belum ada data.'])

<tr>
    <td colspan="{{ $colspan }}" class="px-4 py-12 text-center">
        <x-heroicon-o-inbox class="mx-auto h-10 w-10 text-slate-300" />
        <p class="mt-2 text-sm text-slate-500">{{ $message }}</p>
        {{ $slot }}
    </td>
</tr>
