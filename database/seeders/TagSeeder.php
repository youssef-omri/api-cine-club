<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tags = [
            ['name' => 'Subtitled', 'slug' => 'subtitled'],
            ['name' => '4K Restoration', 'slug' => '4k-restoration'],
            ['name' => 'Director Q&A', 'slug' => 'director-qa'],
            ['name' => 'Late Night', 'slug' => 'late-night'],
            ['name' => 'Classic', 'slug' => 'classic'],
        ];

        foreach ($tags as $tag) {
            Tag::query()->updateOrCreate(
                ['slug' => $tag['slug']],
                $tag,
            );
        }
    }
}
