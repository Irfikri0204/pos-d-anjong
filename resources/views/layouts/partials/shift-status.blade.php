{{-- Info shift aktif di topbar (hanya untuk user yang bisa buka/tutup shift). --}}
@can('shifts.operate')
    @php($activeShift = \App\Models\CashShift::where('user_id', auth()->id())->open()->first(['id', 'opened_at']))
    @if ($activeShift)
        <a href="{{ route('shifts.show', $activeShift) }}"
           class="hidden items-center gap-2 rounded-lg border border-green-200 bg-green-50 px-3 py-1.5 text-xs font-medium text-green-700 hover:bg-green-100 md:flex"
           title="Lihat shift aktif">
            <span class="h-2 w-2 rounded-full bg-green-500"></span>
            Shift aktif sejak {{ $activeShift->opened_at->format('H:i') }}
        </a>
    @else
        <a href="{{ route('shifts.create') }}"
           class="hidden items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700 hover:bg-amber-100 md:flex">
            <span class="h-2 w-2 rounded-full bg-amber-500"></span>
            Belum buka shift
        </a>
    @endif
@endcan
