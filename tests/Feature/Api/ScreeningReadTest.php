<?php

use App\Models\Genre;
use App\Models\Screening;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('GET /api/screenings returns paginated screenings with eager-loaded relations and ISO 8601 dates', function (): void {
    $user = User::factory()->create();
    $genre = Genre::factory()->create(['name' => 'Sci-Fi', 'slug' => 'sci-fi']);
    $tags = Tag::factory()->count(2)->create();

    $screenings = Screening::factory()
        ->count(12)
        ->for($user)
        ->for($genre)
        ->create();

    $screenings->each(fn (Screening $screening) => $screening->tags()->attach($tags->pluck('id')->all()));

    $response = $this->getJson('/api/screenings');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'title',
                    'slug',
                    'synopsis',
                    'ticket_price',
                    'max_seats',
                    'screening_date',
                    'is_open',
                    'created_at',
                    'updated_at',
                    'user' => ['id', 'name', 'email'],
                    'genre' => ['id', 'name', 'slug', 'description'],
                    'tags' => [
                        '*' => ['id', 'name', 'slug'],
                    ],
                ],
            ],
            'links',
            'meta' => ['current_page', 'per_page', 'total'],
        ])
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.total', 12)
        ->assertJsonCount(10, 'data');

    $first = $response->json('data.0');
    expect($first['screening_date'])->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/')
        ->and($first['created_at'])->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/')
        ->and($first['updated_at'])->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/');
});

test('GET /api/screenings filters by exact genre slug', function (): void {
    $user = User::factory()->create();
    $sciFi = Genre::factory()->create(['name' => 'Sci-Fi', 'slug' => 'sci-fi']);
    $thriller = Genre::factory()->create(['name' => 'Thriller', 'slug' => 'thriller']);

    Screening::factory()->count(3)->for($user)->for($sciFi)->create();
    Screening::factory()->count(2)->for($user)->for($thriller)->create();

    $response = $this->getJson('/api/screenings?genre=sci-fi');

    $response->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('meta.total', 3);

    foreach ($response->json('data') as $item) {
        expect($item['genre']['slug'])->toBe('sci-fi');
    }
});

test('GET /api/screenings/{screening} returns a single screening and 404 JSON for missing id', function (): void {
    $user = User::factory()->create();
    $genre = Genre::factory()->create();
    $tag = Tag::factory()->create();
    $screening = Screening::factory()->for($user)->for($genre)->create();
    $screening->tags()->attach($tag->id);

    $this->getJson("/api/screenings/{$screening->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $screening->id)
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.genre.id', $genre->id)
        ->assertJsonCount(1, 'data.tags');

    $this->get('/api/screenings/999999')
        ->assertNotFound()
        ->assertHeader('Content-Type', 'application/json');
});

test('GET /api/genres and GET /api/genres/{genre} include screenings_count without lazy loading errors', function (): void {
    $user = User::factory()->create();
    $genre = Genre::factory()->create(['name' => 'Documentary', 'slug' => 'documentary']);
    $tag = Tag::factory()->create();

    $screenings = Screening::factory()->count(4)->for($user)->for($genre)->create();
    $screenings->each(fn (Screening $screening) => $screening->tags()->attach($tag->id));

    $this->getJson('/api/genres')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'documentary')
        ->assertJsonPath('data.0.screenings_count', 4);

    $this->getJson('/api/genres/documentary')
        ->assertOk()
        ->assertJsonPath('data.slug', 'documentary')
        ->assertJsonPath('data.screenings_count', 4)
        ->assertJsonCount(4, 'data.screenings');
});
