<?php

namespace Database\Factories;

use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Book> */
class BookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'external_id' => null,
            'title' => fake()->sentence(3),
            'author_name' => fake()->name(),
            'first_publish_year' => fake()->numberBetween(1950, 2025),
            'synced_at' => null,
        ];
    }
}
