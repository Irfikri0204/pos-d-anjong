<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dilindungi middleware permission:reports.view
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dari' => $this->query('dari') ?: now()->startOfMonth()->toDateString(),
            'sampai' => $this->query('sampai') ?: now()->toDateString(),
            'kelompok' => $this->query('kelompok') ?: 'hari',
        ]);
    }

    public function rules(): array
    {
        return [
            'dari' => ['required', 'date_format:Y-m-d'],
            // Laporan posisi stok hanya memakai "sampai", jadi "dari" diabaikan.
            'sampai' => ['required', 'date_format:Y-m-d', ...($this->route('type')?->isSnapshot() ? [] : ['after_or_equal:dari'])],
            'kelompok' => ['required', 'in:hari,bulan'],
        ];
    }

    public function attributes(): array
    {
        return ['dari' => 'tanggal awal', 'sampai' => 'tanggal akhir', 'kelompok' => 'pengelompokan'];
    }

    public function messages(): array
    {
        return ['sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.'];
    }

    /** Filter tidak valid: kembali ke laporan yang sama dengan periode default, bukan ke URL yang salah. */
    protected function getRedirectUrl(): string
    {
        return route('reports.show', $this->route('type'));
    }

    public function from(): Carbon
    {
        return Carbon::parse($this->validated('dari'));
    }

    public function to(): Carbon
    {
        return Carbon::parse($this->validated('sampai'));
    }
}
