<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Unit> */
class UnitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Satuan '.fake()->unique()->numberBetween(1, 99999),
            'description' => null,
            'allow_decimal' => false,
        ];
    }
}
