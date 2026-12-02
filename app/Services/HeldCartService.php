<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\CashShift;
use App\Models\HeldCart;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Transaksi tertunda (hold). Isi disimpan sebagai payload; harga & stok dihitung ulang saat dilanjutkan.
 */
class HeldCartService
{
    public const MAX_PER_USER = 10;

    /**
     * @param  array{items: list<array{product_id: int, qty: float, discount_type: ?string, discount_value: float}>,
     *               discount_type: ?string, discount_value: float, customer_id: ?int, notes: ?string}  $payload
     */
    public function hold(User $user, array $payload, ?string $label, float $total): HeldCart
    {
        if (empty($payload['items'])) {
            throw new BusinessException('Keranjang kosong, tidak ada yang bisa ditahan.');
        }

        return DB::transaction(function () use ($user, $payload, $label, $total) {
            $count = HeldCart::where('user_id', $user->id)->lockForUpdate()->count();

            if ($count >= self::MAX_PER_USER) {
                throw new BusinessException('Maksimal '.self::MAX_PER_USER.' transaksi tertunda. Selesaikan atau hapus salah satunya dulu.');
            }

            return HeldCart::create([
                'user_id' => $user->id,
                'cash_shift_id' => CashShift::where('user_id', $user->id)->open()->value('id'),
                'customer_id' => $payload['customer_id'] ?? null,
                'label' => trim((string) $label) !== '' ? mb_substr(trim($label), 0, 100) : 'Tertunda '.now()->format('H:i'),
                'payload' => $payload,
                'total' => $total,
            ]);
        });
    }

    /** @return Collection<int, HeldCart> */
    public function listFor(User $user): Collection
    {
        return HeldCart::with('customer:id,name')->where('user_id', $user->id)->latest()->get();
    }

    /**
     * Ambil & hapus transaksi tertunda milik user (dilanjutkan di keranjang).
     */
    public function pull(User $user, int $heldCartId): array
    {
        return DB::transaction(function () use ($user, $heldCartId) {
            $held = HeldCart::where('user_id', $user->id)->lockForUpdate()->find($heldCartId);

            if (! $held) {
                throw new BusinessException('Transaksi tertunda tidak ditemukan (mungkin sudah dilanjutkan).');
            }

            $payload = $held->payload;
            $held->delete();

            return $payload;
        });
    }

    public function discard(User $user, int $heldCartId): void
    {
        HeldCart::where('user_id', $user->id)->whereKey($heldCartId)->delete();
    }
}
