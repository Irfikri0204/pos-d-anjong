<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductLabelRequest;
use App\Models\Product;
use App\Support\Barcode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProductLabelController extends Controller
{
    public function create(Request $request): View
    {
        $preselected = collect((array) $request->query('produk', []))
            ->filter(fn ($id) => is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->take(200)
            ->values()
            ->all();

        return view('products.labels', compact('preselected'));
    }

    public function print(ProductLabelRequest $request): Response
    {
        $data = $request->validated();
        $products = Product::whereIn('id', array_column($data['items'], 'product_id'))->get()->keyBy('id');

        $labels = [];
        foreach ($data['items'] as $item) {
            $product = $products[$item['product_id']];

            if (! $product->barcode) {
                continue;
            }

            $image = Barcode::pngDataUri($product->barcode, 2, 40);
            for ($i = 0; $i < $item['qty']; $i++) {
                $labels[] = ['product' => $product, 'image' => $image];
            }
        }

        $columns = (int) $data['columns'];

        $pdf = Pdf::loadView('products.labels-pdf', [
            'rows' => array_chunk($labels, $columns),
            'columns' => $columns,
            'showName' => (bool) ($data['show_name'] ?? true),
            'showPrice' => (bool) ($data['show_price'] ?? true),
            'storeName' => setting('store_name'),
        ])->setPaper('a4');

        return $pdf->stream('label-barcode-'.now()->format('Ymd-His').'.pdf');
    }
}
