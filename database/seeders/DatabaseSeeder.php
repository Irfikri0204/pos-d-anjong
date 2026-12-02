<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Data DEMO lengkap (akun dengan password "password", produk contoh, 30 hari transaksi).
 * Untuk toko sungguhan gunakan ProductionSeeder.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Data demo tidak perlu tercatat di log aktivitas.
        $status = app(ActivityLogStatus::class);
        $status->disable();

        $previousTestNow = Carbon::getTestNow();

        try {
            // Master data dibuat sehari sebelum transaksi pertama, agar kartu & laporan stok runtut.
            Carbon::setTestNow(Carbon::now()->subDays(TransactionSeeder::DAYS)->setTime(9, 0));

            $this->call([
                RolePermissionSeeder::class,
                UserSeeder::class,
                SettingSeeder::class,
                MasterDataSeeder::class,
            ]);

            Carbon::setTestNow($previousTestNow);

            $this->call(TransactionSeeder::class);
        } finally {
            Carbon::setTestNow($previousTestNow);
            $status->enable();
        }
    }
}
