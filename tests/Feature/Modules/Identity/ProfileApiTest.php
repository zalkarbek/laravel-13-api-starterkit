<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

test('a profile request without credentials returns an API error even without an Accept header', function () {
    $this->get('/api/me')
        ->assertUnauthorized()
        ->assertHeader('WWW-Authenticate', 'Bearer')
        ->assertJsonPath('error.code', 'unauthenticated');
});

test('a token with read access receives only the profile fields', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test', ['profile:read']);

    $this->withToken($token->plainTextToken)->getJson('/api/me')
        ->assertOk()
        ->assertExactJson(['data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email]]);
});

test('a token with write access can update only its own profile name', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $token = $user->createToken('test', ['profile:write']);

    $this->withToken($token->plainTextToken)->patchJson('/api/me', [
        'id' => $other->id,
        'name' => 'Updated Name',
        'email' => 'different@example.com',
    ])->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.name', 'Updated Name')
        ->assertJsonPath('data.email', $user->email);

    expect($user->fresh()->name)->toBe('Updated Name')
        ->and($user->fresh()->email)->toBe($user->email)
        ->and($other->fresh()->name)->toBe($other->name);
});

test('a token without write access cannot change the profile', function () {
    $user = User::factory()->create();
    $token = $user->createToken('read-only', ['profile:read']);

    $this->withToken($token->plainTextToken)->patchJson('/api/me', ['name' => 'Denied'])
        ->assertForbidden()
        ->assertJsonPath('error.code', 'forbidden');

    expect($user->fresh()->name)->toBe($user->name);
});

test('invalid profile data returns structured field errors and leaves the profile unchanged', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test', ['profile:write']);

    $this->withToken($token->plainTextToken)->patchJson('/api/me', ['name' => ' '])
        ->assertUnprocessable()
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['details' => ['name']]]);

    expect($user->fresh()->name)->toBe($user->name);
});

test('a client can revoke its current token while preserving other tokens', function () {
    $user = User::factory()->create();
    $token = $user->createToken('current', ['profile:read']);
    $other = $user->createToken('other', ['profile:read']);

    $this->withToken($token->plainTextToken)->deleteJson('/api/tokens/current')->assertNoContent();
    $this->assertModelMissing($token->accessToken);
    $this->assertModelExists($other->accessToken);

    Auth::forgetGuards();
    $this->getJson('/api/me')->assertUnauthorized();
});

test('an expired bearer token cannot read the profile', function () {
    $user = User::factory()->create();
    $token = $user->createToken('expired', ['profile:read'], now()->subMinute());

    $this->withToken($token->plainTextToken)->getJson('/api/me')->assertUnauthorized();
});

test('the API limit applies across separate tokens for one user', function () {
    config(['api.requests_per_minute' => 1]);
    $user = User::factory()->create();
    $first = $user->createToken('first', ['profile:read']);
    $second = $user->createToken('second', ['profile:read']);

    $this->withToken($first->plainTextToken)->getJson('/api/me')->assertOk();

    Auth::forgetGuards();
    $this->withToken($second->plainTextToken)->getJson('/api/me')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertJsonPath('error.code', 'rate_limit_exceeded');
});

test('the console can issue a scoped token for an existing user', function () {
    $user = User::factory()->create();

    $this->artisan('api:token', ['email' => $user->email, '--read-only' => true, '--name' => 'automation'])
        ->assertSuccessful();

    expect($user->tokens()->sole())
        ->name->toBe('automation')
        ->abilities->toBe(['profile:read']);
});
