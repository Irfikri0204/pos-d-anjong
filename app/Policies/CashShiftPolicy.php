<?php

namespace App\Policies;

use App\Models\CashShift;
use App\Models\User;

class CashShiftPolicy
{
    /**
     * Kasir hanya boleh melihat shift miliknya; Manajer/Admin (shifts.view-all) melihat semua.
     */
    public function view(User $user, CashShift $shift): bool
    {
        return $user->can('shifts.view-all') || ($user->can('shifts.operate') && $shift->user_id === $user->id);
    }

    /**
     * Tutup shift: pemilik shift, atau supervisor (shifts.view-all) untuk shift yang lupa ditutup.
     */
    public function close(User $user, CashShift $shift): bool
    {
        if (! $shift->isOpen()) {
            return false;
        }

        return ($user->can('shifts.operate') && $shift->user_id === $user->id) || $user->can('shifts.view-all');
    }
}
