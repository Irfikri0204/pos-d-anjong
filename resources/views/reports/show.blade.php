<x-app-layout :title="'Laporan '.$type->label()">
    <x-slot name="header">
        <x-page-header :title="'Laporan '.$type->label()" :subtitle="$report->period()" :back="route('reports.index')">
            <x-slot name="actions">
                <a href="{{ route('reports.excel', [$type, ...$filters]) }}" class="btn-secondary"><x-heroicon-o-table-cells class="h-4 w-4" /> Excel</a>
                <a href="{{ route('reports.pdf', [$type, ...$filters]) }}" target="_blank" class="btn-secondary"><x-heroicon-o-document-text class="h-4 w-4" /> PDF</a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <form method="GET" class="card mb-6 flex flex-wrap items-end gap-3 px-5 py-4">
        @unless ($type->isSnapshot())
            <div>
                <label for="dari" class="form-label">Dari</label>
                <input id="dari" type="date" name="dari" value="{{ $filters['dari'] }}" class="form-input">
            </div>
        @endunless
        <div>
            <label for="sampai" class="form-label">{{ $type->isSnapshot() ? 'Per tanggal' : 'Sampai' }}</label>
            <input id="sampai" type="date" name="sampai" value="{{ $filters['sampai'] }}" class="form-input">
        </div>
        @if ($type->groupable())
            <div>
                <label for="kelompok" class="form-label">Kelompokkan</label>
                <select id="kelompok" name="kelompok" class="form-input">
                    <option value="hari" @selected($filters['kelompok'] === 'hari')>Per hari</option>
                    <option value="bulan" @selected($filters['kelompok'] === 'bulan')>Per bulan</option>
                </select>
            </div>
        @endif
        <button type="submit" class="btn-primary"><x-heroicon-o-funnel class="h-4 w-4" /> Tampilkan</button>

        @unless ($type->isSnapshot())
            <div class="flex flex-wrap gap-1.5 xl:ml-auto">
                @foreach ($presets as $label => $range)
                    <a href="{{ route('reports.show', [$type, ...$range, 'kelompok' => $filters['kelompok']]) }}"
                       @class(['rounded-full px-3 py-1.5 text-xs font-medium',
                           'bg-primary-600 text-white' => $filters['dari'] === $range['dari'] && $filters['sampai'] === $range['sampai'],
                           'bg-slate-100 text-slate-600 hover:bg-slate-200' => $filters['dari'] !== $range['dari'] || $filters['sampai'] !== $range['sampai']])>{{ $label }}</a>
                @endforeach
            </div>
        @endunless

        @if ($errors->any())
            <p class="form-error w-full">{{ $errors->first() }}</p>
        @endif
    </form>

    <div class="card">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        @foreach ($report->columns as $column)
                            <th @class(['whitespace-nowrap', 'text-right' => \App\Support\Report::isNumeric($column['type'])])>{{ $column['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            @foreach ($report->columns as $column)
                                <td @class([
                                    'whitespace-nowrap text-right tabular-nums' => \App\Support\Report::isNumeric($column['type']),
                                    'whitespace-nowrap' => in_array($column['type'], ['date', 'datetime', 'month']),
                                    'text-red-600' => \App\Support\Report::isNumeric($column['type']) && $row[$column['key']] < 0,
                                ])>{{ \App\Support\Report::format($row[$column['key']], $column['type']) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <x-table.empty :colspan="count($report->columns)" message="Tidak ada data pada periode ini." />
                    @endforelse
                </tbody>
                @if ($report->rows && $report->totals)
                    <tfoot>
                        <tr class="bg-primary-50 font-semibold text-primary-900">
                            @foreach ($report->columns as $i => $column)
                                <td @class(['whitespace-nowrap px-4 py-3', 'text-right tabular-nums' => \App\Support\Report::isNumeric($column['type'])])>
                                    @if ($i === 0)
                                        TOTAL
                                    @elseif (isset($report->totals[$column['key']]))
                                        {{ \App\Support\Report::format($report->totals[$column['key']], $column['type']) }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        <div class="border-t border-slate-200 px-5 py-3">
            {{ $rows->links() }}
            <p class="mt-2 text-xs text-slate-500">{{ $type->note() }}</p>
        </div>
    </div>
</x-app-layout>
