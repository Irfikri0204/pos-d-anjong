<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VoidSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi lewat SalePolicy::void di controller
    }

    public function rules(): array
    {
        return [
            'void_reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['void_reason' => 'alasan void'];
    }

    public function messages(): array
    {
        return ['void_reason.required' => 'Alasan void wajib diisi.'];
    }
}
