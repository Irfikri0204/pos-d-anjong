<?php

namespace App\Http\Controllers;

use App\Exports\ProductsExport;
use App\Exports\ProductTemplateExport;
use App\Http\Requests\ProductImportRequest;
use App\Services\ProductImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Import & export produk via Excel.
 */
class ProductTransferController extends Controller
{
    public function export(Request $request): BinaryFileResponse
    {
        $filters = $request->only(['search', 'category', 'status', 'stock']);

        if (($filters['status'] ?? null) === 'dihapus' && ! $request->user()->can('master-data.delete')) {
            unset($filters['status']);
        }

        return Excel::download(new ProductsExport($filters), 'produk-'.now()->format('Ymd-His').'.xlsx');
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new ProductTemplateExport, 'template-import-produk.xlsx');
    }

    public function create(): View
    {
        return view('products.import');
    }

    public function store(ProductImportRequest $request, ProductImportService $importer): RedirectResponse
    {
        try {
            $result = $importer->importFile($request->file('file'));
        } catch (\Throwable $e) {
            Log::warning('Import produk gagal', ['error' => $e->getMessage()]);

            return back()->with('error', 'File tidak dapat dibaca atau terjadi kesalahan saat menyimpan. Pastikan memakai template yang disediakan.');
        }

        if ($result->hasErrors()) {
            return back()
                ->with('importErrors', $result->errors)
                ->with('error', 'Import dibatalkan: ada '.angka(count($result->errors)).' baris bermasalah. Tidak ada data yang disimpan.');
        }

        activity('produk')->causedBy($request->user())
            ->withProperties(['baru' => $result->created, 'diperbarui' => $result->updated])
            ->log('Import produk dari Excel');

        $redirect = redirect()->route('products.index')->with('success', $result->summary());

        if ($result->belowCost) {
            $redirect->with('warning', angka(count($result->belowCost)).' produk memiliki harga jual di bawah harga beli: '
                .implode(', ', array_slice($result->belowCost, 0, 5)).(count($result->belowCost) > 5 ? ', dll.' : '.'));
        }

        return $redirect;
    }
}
