<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan aplikasi yang disimpan di tabel "settings" dan di-cache.
 */
class SettingService
{
    private const CACHE_KEY = 'app_settings';

    /**
     * Nilai bawaan sekaligus daftar key yang dikenal beserta tipenya.
     *
     * @var array<string, array{0: string, 1: mixed}>
     */
    public const DEFAULTS = [
        'store_name' => ['string', "Toko D'Anjong"],
        'store_address' => ['string', ''],
        'store_phone' => ['string', ''],
        'store_logo' => ['string', null],
        'receipt_footer' => ['string', 'Terima kasih atas kunjungan Anda'],
        'receipt_paper' => ['string', '80'],
        'tax_enabled' => ['bool', false],
        'tax_rate' => ['float', 11.0],
        'invoice_prefix' => ['string', 'INV'],
        'points_enabled' => ['bool', true],
        'points_per_amount' => ['int', 10000],
    ];

    /** @var array<string, mixed>|null */
    private ?array $loaded = null;

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $stored = Cache::rememberForever(self::CACHE_KEY, fn () => Setting::query()->pluck('value', 'key')->all());

        $values = [];
        foreach (self::DEFAULTS as $key => [$type, $default]) {
            $values[$key] = array_key_exists($key, $stored) ? $this->cast($type, $stored[$key]) : $default;
        }

        return $this->loaded = $values;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                continue;
            }

            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            Setting::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        }

        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    private function cast(string $type, mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'int' => (int) $value,
            'float' => (float) $value,
            default => (string) $value,
        };
    }
}
