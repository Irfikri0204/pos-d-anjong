<?php

namespace App\Http\Controllers;

use App\Enums\ReportType;
use App\Exports\ReportExport;
use App\Http\Requests\ReportRequest;
use App\Services\ReportService;
use App\Support\Report;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    private const PER_PAGE = 50;

    /** PDF lebih dari ini sangat lambat dibuat; arahkan ke Excel. */
    private const MAX_PDF_ROWS = 1500;

    public function __construct(private ReportService $reports) {}

    public function index(): View
    {
        return view('reports.index', ['types' => ReportType::cases()]);
    }

    public function show(ReportRequest $request, ReportType $type): View
    {
        $report = $this->build($request, $type);
        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('reports.show', [
            'report' => $report,
            'type' => $type,
            'filters' => $request->validated(),
            'rows' => new LengthAwarePaginator(
                array_slice($report->rows, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
                count($report->rows), self::PER_PAGE, $page,
                ['path' => $request->url(), 'query' => $request->validated()],
            ),
            'presets' => $this->presets(),
        ]);
    }

    public function excel(ReportRequest $request, ReportType $type): Response
    {
        $report = $this->build($request, $type);

        return Excel::download(new ReportExport($report), $report->filename('xlsx'));
    }

    public function pdf(ReportRequest $request, ReportType $type): Response
    {
        $report = $this->build($request, $type);

        if (count($report->rows) > self::MAX_PDF_ROWS) {
            return redirect()->route('reports.show', [$type, ...$request->validated()])
                ->with('error', 'Laporan terlalu besar untuk PDF ('.angka(count($report->rows)).' baris). Persempit tanggal atau gunakan export Excel.');
        }

        return Pdf::loadView('reports.pdf', compact('report'))
            ->setPaper('a4', count($report->columns) > 6 ? 'landscape' : 'portrait')
            ->stream($report->filename('pdf'));
    }

    private function build(ReportRequest $request, ReportType $type): Report
    {
        return $this->reports->build($type, $request->from(), $request->to(), $request->validated('kelompok'));
    }

    /** @return array<string, array{dari: string, sampai: string}> */
    private function presets(): array
    {
        $range = fn ($from, $to) => ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()];

        return [
            'Hari ini' => $range(now(), now()),
            '7 hari' => $range(now()->subDays(6), now()),
            '30 hari' => $range(now()->subDays(29), now()),
            'Bulan ini' => $range(now()->startOfMonth(), now()),
            'Bulan lalu' => $range(now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()),
        ];
    }
}
