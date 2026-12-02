<?php

namespace App\Services;

use App\Enums\Role;
use App\Exceptions\BusinessException;
use App\Models\CashShift;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Manajemen akun oleh Admin.
 * Admin tidak bisa menonaktifkan, menghapus, atau menurunkan role dirinya sendiri,
 * sehingga selalu ada minimal satu Admin aktif.
 */
class UserService
{
    /** @param  array{name: string, email: string, password: string, role: string, is_active: bool}  $data */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'is_active' => $data['is_active'],
            ]);

            $user->assignRole($data['role']);
            $this->logRole($user, null, $data['role']);

            return $user;
        });
    }

    /** @param  array{name: string, email: string, role: string, is_active: bool}  $data */
    public function update(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor) {
            $oldRole = $user->roleLabel();
            $roleChanged = $oldRole !== $data['role'];
            $deactivated = $user->is_active && ! $data['is_active'];

            if ($user->is($actor) && ($roleChanged || $deactivated)) {
                throw new BusinessException('Anda tidak bisa mengubah role atau menonaktifkan akun Anda sendiri.');
            }

            // Manajer tidak bisa berjualan, jadi shift yang terbuka akan menggantung.
            if ($deactivated || ($roleChanged && $data['role'] === Role::Manajer->value)) {
                $this->ensureNoOpenShift($user, $deactivated ? 'dinonaktifkan' : 'dijadikan Manajer');
            }

            $user->update(['name' => $data['name'], 'email' => $data['email'], 'is_active' => $data['is_active']]);

            if ($roleChanged) {
                $user->syncRoles([$data['role']]);
                $this->logRole($user, $oldRole, $data['role']);
            }

            if ($deactivated) {
                $this->logoutEverywhere($user);
            }

            return $user;
        });
    }

    public function resetPassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password])->save();
        $this->logoutEverywhere($user);

        activity('user')->performedOn($user)->log("Reset password {$user->name}");
    }

    /**
     * Soft delete: nama kasir tetap tampil di riwayat transaksi.
     */
    public function delete(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw new BusinessException('Anda tidak bisa menghapus akun Anda sendiri.');
        }

        $this->ensureNoOpenShift($user, 'dihapus');

        DB::transaction(function () use ($user) {
            $this->logoutEverywhere($user);
            $user->delete();
        });
    }

    private function ensureNoOpenShift(User $user, string $action): void
    {
        if (CashShift::where('user_id', $user->id)->open()->exists()) {
            throw new BusinessException("{$user->name} masih memiliki shift terbuka. Tutup shift-nya dulu sebelum akun {$action}.");
        }
    }

    /**
     * Akhiri semua sesi login (termasuk "ingat saya") di semua perangkat.
     */
    private function logoutEverywhere(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    private function logRole(User $user, ?string $old, string $new): void
    {
        activity('user')->performedOn($user)
            ->withChanges(['attributes' => ['role' => $new], 'old' => ['role' => $old]])
            ->log($old ? "Ubah role {$user->name}" : "Tetapkan role {$user->name}");
    }
}
