<?php

namespace App\Http\Requests;

use App\Livewire\ProductLabelPicker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProductLabelRequest extends FormRequest
{
    public const MAX_TOTAL = 2000;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:'.ProductLabelPicker::MAX_PER_PRODUCT],
            'columns' => ['required', 'integer', 'in:3,4,5'],
            'show_name' => ['boolean'],
            'show_price' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $total = collect($this->input('items', []))->sum(fn ($i) => (int) ($i['qty'] ?? 0));
                if ($total > self::MAX_TOTAL) {
                    $validator->errors()->add('items', 'Maksimal '.angka(self::MAX_TOTAL).' label sekali cetak (diminta '.angka($total).').');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'items' => 'daftar produk',
            'items.*.product_id' => 'produk',
            'items.*.qty' => 'jumlah label',
            'columns' => 'ukuran label',
        ];
    }

    public function messages(): array
    {
        return ['items.required' => 'Pilih minimal satu produk untuk dicetak labelnya.'];
    }
}
