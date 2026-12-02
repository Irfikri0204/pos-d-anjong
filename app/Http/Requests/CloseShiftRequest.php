<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CloseShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi lewat CashShiftPolicy::close di controller
    }

    public function rules(): array
    {
        return [
            'actual_cash' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'closing_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['actual_cash' => 'kas aktual', 'closing_note' => 'catatan'];
    }

    public function messages(): array
    {
        return ['actual_cash.required' => 'Hitung uang di laci lalu isi kas aktual.'];
    }
}
