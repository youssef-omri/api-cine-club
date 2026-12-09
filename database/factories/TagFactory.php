<?php

namespace Database\Factories;

use App\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    /**
     * Realistic screening tags used by the factory.
     *
     * @var list<string>
     */
    protected static array $tags = [
        'Subtitled',
        '4K Restoration',
        'Director Q&A',
        'Late Night',
        'Classic',
        '35mm Print',
        'Premiere',
        'Cult Favorite',
        'Silent Film',
        'Live Score',
    ];

    /**
     * Sequential index to provide realistic unique tags before falling back.
     */
    protected static int $index = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        if (static::$index < count(static::$tags)) {
            $name = static::$tags[static::$index];
            static::$index++;
        } else {
            $name = Str::title(fake()->unique()->words(2, true));
        }

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 9999),
        ];
    }
}
