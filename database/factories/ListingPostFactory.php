<?php

namespace Database\Factories;

use App\Models\ListingPost;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ListingPost>
 */
class ListingPostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => 'article',
            'title' => fake()->sentence(4),
            'body' => fake()->sentence(),
            'status' => 'pending',
        ];
    }

    public function published(): static
    {
        return $this->state(['status' => 'published', 'published_at' => now()]);
    }
}
