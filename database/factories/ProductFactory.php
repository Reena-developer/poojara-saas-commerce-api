<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'name'           => fake()->words(3, true),
            'sku'            => strtoupper(fake()->unique()->bothify('SKU-####-??')),
            'description'    => fake()->paragraph(),
            'price'          => fake()->randomFloat(2, 1, 9999),
            'stock_quantity' => fake()->numberBetween(0, 500),
            'status'         => 'active',
        ];
    }

    public function inactive(): static
    {
        return $this->state(['status' => 'inactive']);
    }

    public function outOfStock(): static
    {
        return $this->state(['stock_quantity' => 0]);
    }
}