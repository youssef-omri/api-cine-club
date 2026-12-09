<?php

namespace Database\Factories;

use App\Models\Genre;
use App\Models\Screening;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Screening>
 */
class ScreeningFactory extends Factory
{
    /**
     * Realistic cine-club film titles.
     *
     * @var list<string>
     */
    protected static array $titles = [
        'Solaris',
        'Blade Runner',
        'Stalker',
        'Chinatown',
        'Vertigo',
        'Parasite',
        'Memories of Murder',
        'Arrival',
        'Metropolis',
        '2001: A Space Odyssey',
        'In the Mood for Love',
        'Mulholland Drive',
        'The Thing',
        'Blade Runner 2049',
        'La Jetee',
        'Ex Machina',
        'The Lighthouse',
        'No Country for Old Men',
        'Koyaanisqatsi',
        'Paris, Texas',
        'The Third Man',
        'Rashomon',
        'Chungking Express',
        'Close-Up',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->randomElement(static::$titles);

        return [
            'user_id' => User::factory(),
            'genre_id' => Genre::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1000, 99999),
            'synopsis' => fake()->paragraphs(2, true),
            'ticket_price' => fake()->randomFloat(2, 6, 22),
            'max_seats' => fake()->numberBetween(25, 180),
            'screening_date' => fake()->dateTimeBetween('now', '+3 months')->format('Y-m-d'),
            'is_open' => fake()->boolean(85),
        ];
    }

    /**
     * Indicate that the screening is closed for registration.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_open' => false,
        ]);
    }
}
