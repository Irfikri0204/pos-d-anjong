<?php

namespace Database\Factories;

use App\Enums\ShiftStatus;
use App\Models\CashShift;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CashShift> */
class CashShiftFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => ShiftStatus::Open,
            'opened_at' => now(),
            'opening_cash' => 200000,
        ];
    }

    public function closed(): static
    {
        return $this->state([
            'status' => ShiftStatus::Closed,
            'closed_at' => now(),
        ]);
    }
}
