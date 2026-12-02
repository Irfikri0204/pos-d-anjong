<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Services\ProductService;
use App\Support\Barcode;
use App\Support\ProductCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function index(): View
    {
        return view('products.index');
    }

    public function create(): View
    {
        return view('products.form', $this->formData(new Product));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->products->create($request->validated(), $request->file('image'));

        return redirect()->route('products.show', $product)
            ->with('success', "Produk {$product->name} berhasil ditambahkan.")
            ->with('warning', $request->priceWarning());
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'unit']);

        $movements = $product->stockMovements()->with('user:id,name')->latest('id')->limit(10)->get();

        return view('products.show', [
            'product' => $product,
            'movements' => $movements,
            'barcodeSvg' => $product->barcode ? Barcode::svg($product->barcode) : null,
        ]);
    }

    public function edit(Product $product): View
    {
        return view('products.form', $this->formData($product));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->update($product, $request->validated(), $request->file('image'), $request->boolean('remove_image'));

        return redirect()->route('products.show', $product)
            ->with('success', "Produk {$product->name} berhasil diperbarui.")
            ->with('warning', $request->priceWarning());
    }

    /**
     * Soft delete. Riwayat penjualan & kartu stok tetap utuh; produk bisa dipulihkan.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('products.index')->with('success', "Produk {$product->name} berhasil dihapus.");
    }

    public function restore(int $id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();

        return redirect()->route('products.show', $product)->with('success', "Produk {$product->name} berhasil dipulihkan.");
    }

    /**
     * Generate SKU (berdasarkan kategori) dan/atau barcode EAN-13 baru untuk form.
     */
    public function codes(Request $request): JsonResponse
    {
        $category = $request->integer('category_id') ? Category::find($request->integer('category_id')) : null;

        return response()->json([
            'sku' => $category ? ProductCode::nextSku($category) : null,
            'barcode' => ProductCode::generateEan13(),
        ]);
    }

    private function formData(Product $product): array
    {
        if ($product->exists) {
            $product->loadMissing('unit');
        }

        return [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(['id', 'name', 'code']),
            'units' => Unit::orderBy('name')->get(['id', 'name', 'allow_decimal']),
        ];
    }
}
