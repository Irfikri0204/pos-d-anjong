<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Administrator', 'email' => 'admin@pos.test', 'role' => Role::Admin],
            ['name' => 'Manajer Toko', 'email' => 'manajer@pos.test', 'role' => Role::Manajer],
            ['name' => 'Kasir Satu', 'email' => 'kasir@pos.test', 'role' => Role::Kasir],
        ];

        foreach ($users as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => 'password',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles([$data['role']->value]);
        }
    }
}
