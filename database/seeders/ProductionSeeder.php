<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Data awal untuk toko sungguhan: role, satu akun Admin (password acak), pengaturan default, dan satuan umum.
 * Tanpa produk, pelanggan, maupun transaksi contoh. Aman dijalankan ulang.
 */
class ProductionSeeder extends Seeder
{
    private const ADMIN_EMAIL = 'admin@pos.test';

    /** nama => boleh pecahan */
    private const UNITS = ['Pcs' => false, 'Box' => false, 'Botol' => false, 'Bungkus' => false, 'Kaleng' => false, 'Kg' => true, 'Liter' => true];

    public function run(SettingService $settings): void
    {
        $this->call(RolePermissionSeeder::class);

        app(ActivityLogStatus::class)->disable();

        try {
            foreach (self::UNITS as $name => $decimal) {
                Unit::firstOrCreate(['name' => $name], ['allow_decimal' => $decimal]);
            }

            if (Setting::doesntExist()) {
                $settings->set(array_map(fn (array $def) => $def[1], SettingService::DEFAULTS));
            }

            if (User::role(Role::Admin->value)->exists()) {
                $this->command?->info('Akun Admin sudah ada, tidak dibuat ulang.');

                return;
            }

            $password = Str::password(12, symbols: false);
            User::create(['name' => 'Administrator', 'email' => self::ADMIN_EMAIL, 'password' => $password])->assignRole(Role::Admin->value);

            $this->command?->warn('Akun Admin: '.self::ADMIN_EMAIL.' / '.$password);
            $this->command?->warn('Catat password ini sekarang, lalu ganti email dan password lewat menu Profil Saya.');
        } finally {
            app(ActivityLogStatus::class)->enable();
        }
    }
}
