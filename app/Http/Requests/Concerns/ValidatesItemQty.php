<?php

namespace App\Http\Requests\Concerns;

use App\Models\Product;
use Illuminate\Validation\Validator;

/**
 * Tolak qty pecahan untuk produk dengan satuan non-pecahan (pcs, botol, ...).
 */
trait ValidatesItemQty
{
    protected function validateWholeNumbers(Validator $validator, string $field, string $label): void
    {
        $items = collect($this->input('items', []));
        $products = Product::with('unit:id,name,allow_decimal')
            ->whereIn('id', $items->pluck('product_id')->filter(fn ($id) => is_numeric($id)))
            ->get(['id', 'name', 'unit_id'])
            ->keyBy('id');

        foreach ($items as $i => $item) {
            $product = $products[$item['product_id'] ?? 0] ?? null;
            $value = $item[$field] ?? null;

            if ($product && is_numeric($value) && ! $product->unit->allow_decimal && floor((float) $value) != (float) $value) {
                $validator->errors()->add("items.{$i}.{$field}", "{$label} {$product->name} harus bilangan bulat (satuan {$product->unit->name}).");
            }
        }
    }
}
