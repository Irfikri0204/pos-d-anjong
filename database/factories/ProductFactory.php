<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Support\ProductCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $cost = fake()->numberBetween(10, 500) * 100;

        return [
            'sku' => 'TST-'.fake()->unique()->numerify('######'),
            'barcode' => ProductCode::generateEan13(),
            'name' => 'Produk '.fake()->unique()->words(2, true),
            'category_id' => Category::factory(),
            'unit_id' => Unit::factory(),
            'cost_price' => $cost,
            'selling_price' => $cost + fake()->numberBetween(1, 50) * 100,
            'min_stock' => 5,
            'is_active' => true,
        ];
    }

    /**
     * Set stok langsung (khusus test/seed). Di aplikasi stok berubah lewat StockService.
     */
    public function withStock(float $stock): static
    {
        return $this->afterCreating(fn (Product $p) => $p->forceFill(['stock' => $stock])->saveQuietly());
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
