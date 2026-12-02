<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaleReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi lewat SalePolicy::return di controller
    }

    public function rules(): array
    {
        return [
            'sale_id' => ['required', 'integer', 'exists:sales,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sale_item_id' => ['required', 'integer', 'distinct'],
            'items.*.qty' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'refund_method' => ['required', Rule::in(array_map(fn (PaymentMethod $m) => $m->value, PaymentMethod::payable()))],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $total = collect($this->input('items', []))->sum(fn ($i) => (float) ($i['qty'] ?? 0));
            if ($total <= 0) {
                $validator->errors()->add('items', 'Isi qty retur minimal pada satu item.');
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'items.*.qty' => 'qty retur',
            'refund_method' => 'metode refund',
            'reason' => 'alasan retur',
        ];
    }
}
