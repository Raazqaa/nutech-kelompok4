<?php

namespace Database\Factories;

use App\Models\Auction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Auction>
 */
class AuctionFactory extends Factory
{
    public function definition(): array
    {
        $startingPrice = fake()->numberBetween(10, 50) * 1000;

        return [
            'seller_id' => User::factory()->seller(),
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(12),
            'category' => fake()->randomElement(Auction::CATEGORIES),
            'quantity' => fake()->numberBetween(1, 10).' kotak',
            'starting_price' => $startingPrice,
            'current_price' => $startingPrice,
            'min_increment' => 2000,
            'expires_at' => now()->addHours(12),
            'ends_at' => now()->addHours(3),
            'status' => Auction::STATUS_OPEN,
            'winner_id' => null,
            'closed_at' => null,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'ends_at' => now()->subMinutes(10),
            'status' => Auction::STATUS_OPEN,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'ends_at' => now()->subHour(),
            'status' => Auction::STATUS_CLOSED,
            'closed_at' => now()->subHour(),
        ]);
    }
}
