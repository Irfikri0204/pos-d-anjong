<?php

namespace App\Policies;

use App\Models\Sale;
use App\Models\User;
use App\Services\VoidService;

class SalePolicy
{
    /**
     * Kasir hanya boleh melihat/cetak ulang transaksinya sendiri.
     */
    public function view(User $user, Sale $sale): bool
    {
        return $user->can('sales.view-all') || ($user->can('sales.view-own') && $sale->user_id === $user->id);
    }

    public function reprint(User $user, Sale $sale): bool
    {
        return $user->can('sales.reprint') && $this->view($user, $sale);
    }

    /**
     * Void: Manajer/Admin, transaksi belum diretur, dan shift-nya masih terbuka.
     */
    public function void(User $user, Sale $sale): bool
    {
        return $user->can('sales.void') && $this->view($user, $sale) && VoidService::voidable($sale);
    }

    public function return(User $user, Sale $sale): bool
    {
        return $user->can('sales.return') && $this->view($user, $sale) && ! $sale->isVoided()
            && $sale->loadMissing('items')->items->contains(fn ($item) => $item->returnableQty() > 0);
    }
}
