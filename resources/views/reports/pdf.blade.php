<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ $report->type->label() }}</title>
    <style>
        @page { margin: 12mm 10mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #0f172a; }
        h1 { font-size: 14pt; margin: 0 0 2px; color: #1e40af; }
        .muted { color: #64748b; }
        .header { border-bottom: 2px solid #1e40af; padding-bottom: 8px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { background: #1e40af; color: #fff; text-align: left; padding: 5px; font-size: 7.5pt; }
        td { padding: 4px 5px; border-bottom: 1px solid #e2e8f0; }
        .right { text-align: right; }
        .total td { background: #dbeafe; font-weight: bold; border-bottom: none; }
        .note { margin-top: 10px; font-size: 7pt; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laporan {{ $report->type->label() }}</h1>
        <div><b>{{ setting('store_name') }}</b>{{ setting('store_address') ? ' · '.setting('store_address') : '' }}</div>
        <div class="muted">Periode: {{ $report->period() }} · Dicetak {{ tanggal(now()) }} oleh {{ auth()->user()->name }}</div>
    </div>

    <table>
        <thead>
            <tr>
                @foreach ($report->columns as $column)
                    <th class="{{ \App\Support\Report::isNumeric($column['type']) ? 'right' : '' }}">{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($report->rows as $row)
                <tr>
                    @foreach ($report->columns as $column)
                        <td class="{{ \App\Support\Report::isNumeric($column['type']) ? 'right' : '' }}">{{ \App\Support\Report::format($row[$column['key']], $column['type']) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($report->columns) }}" class="muted">Tidak ada data pada periode ini.</td></tr>
            @endforelse
            @if ($report->rows && $report->totals)
                <tr class="total">
                    @foreach ($report->columns as $i => $column)
                        <td class="{{ \App\Support\Report::isNumeric($column['type']) ? 'right' : '' }}">{{ $i === 0 ? 'TOTAL' : (isset($report->totals[$column['key']]) ? \App\Support\Report::format($report->totals[$column['key']], $column['type']) : '') }}</td>
                    @endforeach
                </tr>
            @endif
        </tbody>
    </table>

    <p class="note">{{ $report->type->note() }}</p>
</body>
</html>
