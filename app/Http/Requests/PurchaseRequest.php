<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesItemQty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PurchaseRequest extends FormRequest
{
    use ValidatesItemQty;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reference_number' => $this->filled('reference_number') ? trim((string) $this->input('reference_number')) : null,
            'items' => array_values((array) $this->input('items', [])),
        ]);
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:300'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'items.*.cost_price' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ];
    }

    public function after(): array
    {
        return [fn (Validator $validator) => $this->validateWholeNumbers($validator, 'qty', 'Qty')];
    }

    public function attributes(): array
    {
        return [
            'supplier_id' => 'supplier',
            'purchase_date' => 'tanggal pembelian',
            'reference_number' => 'no. faktur supplier',
            'notes' => 'catatan',
            'items' => 'daftar barang',
            'items.*.product_id' => 'produk',
            'items.*.qty' => 'qty',
            'items.*.cost_price' => 'harga beli',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Tambahkan minimal satu barang yang dibeli.',
            'items.*.product_id.distinct' => 'Produk yang sama muncul lebih dari sekali.',
            'items.*.qty.gt' => 'Qty harus lebih dari 0.',
            'purchase_date.before_or_equal' => 'Tanggal pembelian tidak boleh melebihi hari ini.',
        ];
    }
}
