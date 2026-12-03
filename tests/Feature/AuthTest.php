<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('issues a token for valid credentials', function () {
    $user = User::factory()->create();

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk();

    expect($response->json('access_token'))->toBeString()
        ->and($response->json('token_type'))->toBe('bearer')
        ->and($response->json('expires_in'))->toBeInt();
});

it('rejects invalid credentials', function () {
    $user = User::factory()->create();

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertUnauthorized();
});

it('returns the authenticated user', function () {
    $user = User::factory()->create();
    $token = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->json('access_token');

    $this->withToken($token)
        ->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('id', $user->id)
        ->assertJsonMissingPath('password');
});

it('returns the authenticated user via the api guard', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'api')
        ->getJson('/api/me')
        ->assertOk()
        ->assertJsonPath('id', $user->id)
        ->assertJsonMissingPath('password');
});

it('requires a token for protected endpoints', function () {
    $this->getJson('/api/me')->assertUnauthorized();
});

it('invalidates the token on logout', function () {
    $user = User::factory()->create();
    $token = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->json('access_token');

    $this->withToken($token)->postJson('/api/logout')->assertOk();
    $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
});

it('refreshes a token', function () {
    $user = User::factory()->create();
    $token = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->json('access_token');

    $response = $this->withToken($token)->postJson('/api/refresh')->assertOk();

    expect($response->json('access_token'))->toBeString()
        ->and($response->json('access_token'))->not->toBe($token);
});
