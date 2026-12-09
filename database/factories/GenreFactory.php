<?php

namespace Database\Factories;

use App\Models\Genre;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Genre>
 */
class GenreFactory extends Factory
{
    /**
     * Realistic film genres used by the factory.
     *
     * @var list<string>
     */
    protected static array $genres = [
        'Sci-Fi',
        'Thriller',
        'Documentary',
        'Comedy',
        'Drama',
        'Film Noir',
        'Animation',
        'Horror',
        'Mystery',
        'Fantasy',
        'Western',
        'Biography',
    ];

    /**
     * Sequential index to provide realistic unique genres before falling back.
     */
    protected static int $index = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        if (static::$index < count(static::$genres)) {
            $name = static::$genres[static::$index];
            static::$index++;
        } else {
            $name = Str::title(fake()->unique()->words(2, true));
        }

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 9999),
            'description' => fake()->sentence(12),
        ];
    }
}
