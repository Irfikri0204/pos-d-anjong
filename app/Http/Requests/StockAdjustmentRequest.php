<?php

namespace App\Http\Requests;

use App\Enums\AdjustmentReason;
use App\Http\Requests\Concerns\ValidatesItemQty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StockAdjustmentRequest extends FormRequest
{
    use ValidatesItemQty;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['items' => array_values((array) $this->input('items', []))]);
    }

    public function rules(): array
    {
        return [
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'items.*.physical_stock' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'items.*.reason' => ['required', Rule::enum(AdjustmentReason::class)],
        ];
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateWholeNumbers($validator, 'physical_stock', 'Stok fisik'),
            function (Validator $validator) {
                // Alasan "Lainnya" wajib dijelaskan di catatan.
                $needsNote = collect($this->input('items', []))->contains(fn ($i) => ($i['reason'] ?? null) === AdjustmentReason::Other->value);
                if ($needsNote && blank($this->input('notes'))) {
                    $validator->errors()->add('notes', 'Catatan wajib diisi bila ada alasan "Lainnya".');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'notes' => 'catatan',
            'items' => 'daftar produk',
            'items.*.product_id' => 'produk',
            'items.*.physical_stock' => 'stok fisik',
            'items.*.reason' => 'alasan',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Tambahkan minimal satu produk yang disesuaikan.',
            'items.*.product_id.distinct' => 'Produk yang sama muncul lebih dari sekali.',
        ];
    }
}
