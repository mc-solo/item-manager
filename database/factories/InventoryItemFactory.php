<?php

namespace Database\Factories;

use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'item_name' => fake()->randomElement(['Samsung Galaxy A14', 'HP laptop', 'iPhone 12', 'Tecno Spark 10', 'Lenovo tablet']),
            'owner_name' => fake()->name(),
            'owner_phone' => '09' . fake()->numerify('########'),
            'received_at' => now(),
            'notes' => null,
            'storage_location' => 'Shelf ' . fake()->numberBetween(1, 4),
            'accessories' => [],
            'status' => InventoryItem::STATUS_IN_SHOP,
            'received_by' => User::factory(),
        ];
    }

    public function returned(): static
    {
        return $this->state(fn () => [
            'status' => InventoryItem::STATUS_RETURNED,
            'returned_at' => now(),
        ]);
    }
}
