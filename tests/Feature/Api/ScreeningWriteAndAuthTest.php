<?php

use App\Models\Genre;
use App\Models\Screening;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('POST /api/login issues a token for valid credentials and returns 422 for invalid credentials', function (): void {
    $user = User::factory()->create([
        'email' => 'alice@cineclub.test',
    ]);

    $this->postJson('/api/login', [
        'email' => 'alice@cineclub.test',
        'password' => 'wrong-password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email'])
        ->assertJsonPath('errors.email.0', 'Les identifiants fournis sont incorrects.');

    $response = $this->postJson('/api/login', [
        'email' => 'alice@cineclub.test',
        'password' => 'password',
        'device_name' => 'pest-client',
    ]);

    $response->assertCreated()
        ->assertJsonStructure([
            'token',
            'user' => ['id', 'name', 'email'],
        ])
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.email', 'alice@cineclub.test');

    expect($response->json('token'))->toBeString()->not->toBeEmpty();
});

test('POST /api/screenings enforces auth, French validation messages, and creates screening with tags', function (): void {
    $user = User::factory()->create();
    $genre = Genre::factory()->create();
    $tags = Tag::factory()->count(2)->create();

    $this->postJson('/api/screenings', [])->assertUnauthorized();

    $token = $user->createToken('test-token')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/screenings', [
            'genre_id' => 999999,
            'ticket_price' => -5,
            'max_seats' => 0,
            'tags' => [999999],
        ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.title.0', 'Le titre du film est obligatoire.')
        ->assertJsonPath('errors.genre_id.0', 'Le genre sélectionné est invalide.')
        ->assertJsonPath('errors.ticket_price.0', 'Le prix du billet doit être supérieur ou égal à 0.')
        ->assertJsonPath('errors.max_seats.0', 'Le nombre de places doit être au moins 1.');

    $response = $this->withToken($token)
        ->postJson('/api/screenings', [
            'genre_id' => $genre->id,
            'title' => 'Mulholland Drive',
            'synopsis' => 'An aspiring actress navigates a surreal Hollywood mystery.',
            'ticket_price' => 14.5,
            'max_seats' => 90,
            'screening_date' => '2026-12-20',
            'is_open' => true,
            'tags' => $tags->pluck('id')->all(),
        ]);

    $response->assertCreated()
        ->assertJsonPath('data.title', 'Mulholland Drive')
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.genre.id', $genre->id)
        ->assertJsonCount(2, 'data.tags');

    expect($response->json('data.slug'))->toStartWith('mulholland-drive-');
});

test('PUT and DELETE /api/screenings/{screening} enforce ScreeningPolicy ownership', function (): void {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $genre = Genre::factory()->create();
    $tag = Tag::factory()->create();
    $screening = Screening::factory()->for($owner)->for($genre)->create([
        'title' => 'Original Title',
    ]);

    $otherToken = $otherUser->createToken('other-token')->plainTextToken;
    $ownerToken = $owner->createToken('owner-token')->plainTextToken;

    $this->withToken($otherToken)
        ->putJson("/api/screenings/{$screening->id}", ['title' => 'Hacked Title'])
        ->assertForbidden();

    $this->withToken($otherToken)
        ->deleteJson("/api/screenings/{$screening->id}")
        ->assertForbidden();

    auth()->forgetGuards();

    $this->withToken($ownerToken)
        ->putJson("/api/screenings/{$screening->id}", [
            'title' => 'Updated Title',
            'tags' => [$tag->id],
        ])
        ->assertOk()
        ->assertJsonPath('data.title', 'Updated Title')
        ->assertJsonCount(1, 'data.tags');

    expect($screening->fresh()->slug)->toStartWith('updated-title-');

    $this->withToken($ownerToken)
        ->deleteJson("/api/screenings/{$screening->id}")
        ->assertNoContent();

    expect(Screening::query()->find($screening->id))->toBeNull();
});

test('POST /api/logout revokes the current access token', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('session-token')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('id', $user->id);

    $this->withToken($token)
        ->postJson('/api/logout')
        ->assertNoContent();

    auth()->forgetGuards();

    $this->withToken($token)
        ->getJson('/api/user')
        ->assertUnauthorized();
});
