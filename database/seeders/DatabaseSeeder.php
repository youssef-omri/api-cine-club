<?php

namespace Database\Seeders;

use App\Models\Genre;
use App\Models\Screening;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $alice = User::factory()->create([
            'name' => 'Alice',
            'email' => 'alice@cineclub.test',
        ]);

        $bob = User::factory()->create([
            'name' => 'Bob',
            'email' => 'bob@cineclub.test',
        ]);

        $this->call([
            GenreSeeder::class,
            TagSeeder::class,
        ]);

        $users = collect([$alice, $bob]);
        $genres = Genre::query()->get();
        $tags = Tag::query()->get();

        for ($i = 0; $i < 20; $i++) {
            $factory = Screening::factory()
                ->for($users[$i % $users->count()])
                ->for($genres[$i % $genres->count()]);

            if ($i >= 17) {
                $factory = $factory->closed();
            }

            $screening = $factory->create();

            $screening->tags()->attach(
                $tags->random(random_int(1, 3))->pluck('id')->all(),
            );
        }
    }
}
