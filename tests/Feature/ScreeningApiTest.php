<?php

use App\Models\Genre;
use App\Models\Screening;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('list of screenings returns 200 and expected JSON structure', function (): void {
    $user = User::factory()->create();
    $genre = Genre::factory()->create();
    $tags = Tag::factory()->count(2)->create();

    $screenings = Screening::factory()
        ->count(3)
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
                    'user',
                    'genre',
                    'tags',
                ],
            ],
            'links',
            'meta',
        ]);
});

test('filter by genre slug returns only screenings for that parent genre', function (): void {
    $user = User::factory()->create();
    $sciFi = Genre::factory()->create(['name' => 'Sci-Fi', 'slug' => 'sci-fi']);
    $drama = Genre::factory()->create(['name' => 'Drama', 'slug' => 'drama']);

    Screening::factory()->count(2)->for($user)->for($sciFi)->create();
    Screening::factory()->count(3)->for($user)->for($drama)->create();

    $response = $this->getJson('/api/screenings?genre=sci-fi');

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.genre.slug', 'sci-fi');
});

test('creating a screening without token returns 401', function (): void {
    $genre = Genre::factory()->create();

    $this->postJson('/api/screenings', [
        'genre_id' => $genre->id,
        'title' => 'Unauthorized Screening',
        'synopsis' => 'Should not be created without a token.',
        'ticket_price' => 10.00,
        'max_seats' => 50,
        'screening_date' => '2026-12-20',
    ])->assertUnauthorized();
});

test('updating another user screening returns 403', function (): void {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $genre = Genre::factory()->create();
    $screening = Screening::factory()->for($owner)->for($genre)->create();

    Sanctum::actingAs($intruder);

    $this->putJson("/api/screenings/{$screening->id}", [
        'title' => 'Hacked Title',
    ])->assertForbidden();
});

test('creating a screening with invalid payload returns 422', function (): void {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/screenings', [
        'title' => '',
        'ticket_price' => -5,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['title', 'ticket_price', 'genre_id']);
});

test('valid screening creation returns 201 and saves resource and tags in database', function (): void {
    $user = User::factory()->create();
    $genre = Genre::factory()->create();
    $tag1 = Tag::factory()->create();
    $tag2 = Tag::factory()->create();

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/screenings', [
        'genre_id' => $genre->id,
        'title' => 'Blade Runner 2049',
        'synopsis' => 'Special 4K screening',
        'ticket_price' => 12.50,
        'max_seats' => 80,
        'screening_date' => '2026-12-20',
        'is_open' => true,
        'tags' => [$tag1->id, $tag2->id],
    ]);

    $response->assertCreated();

    $this->assertDatabaseHas('screenings', [
        'title' => 'Blade Runner 2049',
        'user_id' => $user->id,
        'genre_id' => $genre->id,
    ]);

    $this->assertDatabaseHas('screening_tag', ['tag_id' => $tag1->id]);
    $this->assertDatabaseHas('screening_tag', ['tag_id' => $tag2->id]);
});

test('login issues a token and owner can delete their screening', function (): void {
    $owner = User::factory()->create([
        'email' => 'member@cineclub.test',
    ]);
    $genre = Genre::factory()->create();
    $screening = Screening::factory()->for($owner)->for($genre)->create();

    $this->postJson('/api/login', [
        'email' => 'member@cineclub.test',
        'password' => 'password',
    ])
        ->assertCreated()
        ->assertJsonStructure(['token', 'user']);

    Sanctum::actingAs($owner);

    $this->deleteJson("/api/screenings/{$screening->id}")
        ->assertNoContent();

    $this->assertDatabaseMissing('screenings', ['id' => $screening->id]);
});

test('POST /api/register creates a user, returns 201 with token, and rejects duplicate email', function (): void {
    $response = $this->postJson('/api/register', [
        'name' => 'Charlie',
        'email' => 'charlie@cineclub.test',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ]);

    $response->assertCreated()
        ->assertJsonStructure([
            'token',
            'user' => ['id', 'name', 'email'],
        ])
        ->assertJsonPath('user.name', 'Charlie')
        ->assertJsonPath('user.email', 'charlie@cineclub.test');

    expect($response->json('token'))->toBeString()->not->toBeEmpty();

    $this->assertDatabaseHas('users', [
        'name' => 'Charlie',
        'email' => 'charlie@cineclub.test',
    ]);

    $this->postJson('/api/register', [
        'name' => 'Charlie Duplicate',
        'email' => 'charlie@cineclub.test',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email'])
        ->assertJsonPath('errors.email.0', 'Cette adresse e-mail est déjà utilisée.');
});

test('GET /api/tags and GET /api/tags/{tag} return tags with screenings_count and 404 for missing tag', function (): void {
    $user = User::factory()->create();
    $genre = Genre::factory()->create();
    $tag = Tag::factory()->create(['name' => '4K Restoration', 'slug' => '4k-restoration']);

    $screenings = Screening::factory()->count(2)->for($user)->for($genre)->create();
    $screenings->each(fn (Screening $screening) => $screening->tags()->attach($tag->id));

    $this->getJson('/api/tags')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', '4k-restoration')
        ->assertJsonPath('data.0.screenings_count', 2);

    $this->getJson("/api/tags/{$tag->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $tag->id)
        ->assertJsonPath('data.slug', '4k-restoration')
        ->assertJsonPath('data.screenings_count', 2);

    $this->getJson('/api/tags/999999')
        ->assertNotFound();
});

test('GET /api/screenings filters by tag slug independently and combined with genre slug', function (): void {
    $user = User::factory()->create();
    $sciFi = Genre::factory()->create(['name' => 'Sci-Fi', 'slug' => 'sci-fi']);
    $drama = Genre::factory()->create(['name' => 'Drama', 'slug' => 'drama']);
    $restoration = Tag::factory()->create(['name' => '4K Restoration', 'slug' => '4k-restoration']);
    $lateNight = Tag::factory()->create(['name' => 'Late Night', 'slug' => 'late-night']);

    $s1 = Screening::factory()->for($user)->for($sciFi)->create();
    $s1->tags()->attach($restoration->id);

    $s2 = Screening::factory()->for($user)->for($drama)->create();
    $s2->tags()->attach($restoration->id);

    $s3 = Screening::factory()->for($user)->for($sciFi)->create();
    $s3->tags()->attach($lateNight->id);

    $this->getJson('/api/screenings?tag=4k-restoration')
        ->assertOk()
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/screenings?genre=sci-fi&tag=4k-restoration')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $s1->id);
});
