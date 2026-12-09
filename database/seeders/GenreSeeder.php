<?php

namespace Database\Seeders;

use App\Models\Genre;
use Illuminate\Database\Seeder;

class GenreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $genres = [
            [
                'name' => 'Sci-Fi',
                'slug' => 'sci-fi',
                'description' => 'Speculative cinema exploring futuristic science, space exploration, and dystopian worlds.',
            ],
            [
                'name' => 'Thriller',
                'slug' => 'thriller',
                'description' => 'High-tension stories driven by suspense, mystery, and psychological intrigue.',
            ],
            [
                'name' => 'Documentary',
                'slug' => 'documentary',
                'description' => 'Non-fiction films examining real-world events, portraits, and cultural history.',
            ],
        ];

        foreach ($genres as $genre) {
            Genre::query()->updateOrCreate(
                ['slug' => $genre['slug']],
                $genre,
            );
        }
    }
}
