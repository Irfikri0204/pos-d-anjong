<?php

use App\Services\SettingService;
use Illuminate\Support\Carbon;

if (! function_exists('setting')) {
    /**
     * Ambil nilai pengaturan toko (dari tabel settings, di-cache).
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingService::class)->get($key, $default);
    }
}

if (! function_exists('rupiah')) {
    /**
     * Format angka ke Rupiah tanpa desimal. Contoh: rupiah(15000) => "Rp 15.000".
     */
    function rupiah(int|float|string|null $amount, bool $withPrefix = true): string
    {
        $amount = (float) ($amount ?? 0);
        $formatted = number_format(abs(round($amount)), 0, ',', '.');
        $sign = $amount < 0 && round($amount) != 0 ? '-' : '';

        return $withPrefix ? "{$sign}Rp {$formatted}" : "{$sign}{$formatted}";
    }
}

if (! function_exists('angka')) {
    /**
     * Format angka dengan pemisah ribuan titik. Contoh: angka(1250.5, 1) => "1.250,5".
     */
    function angka(int|float|string|null $number, int $decimals = 0): string
    {
        return number_format((float) ($number ?? 0), $decimals, ',', '.');
    }
}

if (! function_exists('qty')) {
    /**
     * Format qty/stok: desimal hanya ditampilkan bila ada. Contoh: qty(10) => "10", qty(1.5) => "1,5".
     */
    function qty(int|float|string|null $number): string
    {
        $formatted = number_format((float) ($number ?? 0), 2, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }
}

if (! function_exists('tanggal')) {
    /**
     * Format tanggal Indonesia. Contoh: "24 Nov 2026 14:30".
     */
    function tanggal(DateTimeInterface|string|null $date, bool $withTime = true): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        $carbon = Carbon::parse($date)->locale('id');

        return $carbon->translatedFormat($withTime ? 'j M Y H:i' : 'j M Y');
    }
}
