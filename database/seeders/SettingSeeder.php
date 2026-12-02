<?php

namespace Database\Seeders;

use App\Services\SettingService;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(SettingService $settings): void
    {
        $values = array_map(fn (array $def) => $def[1], SettingService::DEFAULTS);

        $settings->set(array_merge($values, [
            'store_name' => "Toko D'Anjong",
            'store_address' => 'Jl. Merdeka No. 17, Bandung',
            'store_phone' => '0812-3456-7890',
            'receipt_footer' => "Terima kasih atas kunjungan Anda\nBarang yang sudah dibeli tidak dapat ditukar kecuali ada perjanjian",
        ]));
    }
}
