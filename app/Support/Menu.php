<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

class Menu
{
    /**
     * Grup menu yang boleh dilihat user (grup kosong dibuang).
     *
     * @return list<array{group: ?string, items: list<array>}>
     */
    public function for(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $groups = [];

        foreach (config('menu', []) as $group) {
            $items = array_values(array_filter(
                $group['items'],
                fn (array $item) => Route::has($item['route']) && $this->allowed($user, $item['permission'] ?? null),
            ));

            if ($items !== []) {
                $groups[] = ['group' => $group['group'], 'items' => $items];
            }
        }

        return $groups;
    }

    /**
     * Semua item menu (tanpa grup) yang boleh dilihat user.
     *
     * @return list<array>
     */
    public function flatItemsFor(?User $user): array
    {
        return array_merge(...array_map(fn ($g) => $g['items'], $this->for($user)) ?: [[]]);
    }

    private function allowed(User $user, string|array|null $permission): bool
    {
        if ($permission === null) {
            return true;
        }

        return $user->hasAnyPermission((array) $permission);
    }
}
