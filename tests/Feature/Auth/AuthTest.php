<?php

use App\Models\User;

function tokensFor(User $user, string $password = 'Password123'): array
{
    return test()->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => $password,
    ])->json('tokens');
}

it('registers a customer and returns tokens', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'An', 'email' => 'An@Example.com', 'password' => 'Password123',
        'role' => 'admin', // phải bị bỏ qua
    ])->assertCreated()
        ->assertJsonPath('user.email', 'an@example.com')
        ->assertJsonPath('user.role', 'customer')
        ->assertJsonStructure(['tokens' => ['access_token', 'refresh_token', 'expires_in']]);

    expect(User::first()->password)->not->toBe('Password123');
});

it('rejects duplicate emails regardless of case and weak passwords', function () {
    User::factory()->create(['email' => 'an@example.com']);

    $this->postJson('/api/v1/auth/register', ['name' => 'B', 'email' => 'AN@example.com', 'password' => 'Password123'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');

    $this->postJson('/api/v1/auth/register', ['name' => 'B', 'email' => 'b@example.com', 'password' => 'abc'])
        ->assertUnprocessable()->assertJsonValidationErrors('password');
});

it('logs in with email and rejects bad credentials with one message', function () {
    $user = User::factory()->create(['password' => 'Password123']);

    $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Password123'])->assertOk();

    $wrongPassword = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'nope1234'])
        ->assertUnauthorized()->json('message');
    $unknownEmail = $this->postJson('/api/v1/auth/login', ['email' => 'x@example.com', 'password' => 'Password123'])
        ->assertUnauthorized()->json('message');

    expect($wrongPassword)->toBe($unknownEmail);
});

it('does not allow password login for social-only accounts', function () {
    $user = User::factory()->create(['password' => null]);

    $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => ''])->assertUnprocessable();
    $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'Password123'])->assertUnauthorized();
});

it('protects /me and rejects expired access tokens', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();

    $user = User::factory()->create();
    $expired = $user->createToken('t', ['*'], now()->subMinute())->plainTextToken;
    $this->withToken($expired)->getJson('/api/v1/auth/me')->assertUnauthorized();

    $valid = $user->createToken('t', ['*'], now()->addMinutes(5))->plainTextToken;
    app('auth')->forgetGuards();
    $this->withToken($valid)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.email', $user->email);
});

it('rotates refresh tokens and revokes the family on reuse', function () {
    $user = User::factory()->create(['password' => 'Password123']);
    $first = tokensFor($user);

    $second = $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $first['refresh_token']])
        ->assertOk()->json('tokens');
    expect($second['refresh_token'])->not->toBe($first['refresh_token']);

    // dùng lại token cũ => bị từ chối và cả family bị thu hồi
    $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $first['refresh_token']])->assertUnauthorized();
    $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $second['refresh_token']])->assertUnauthorized();

    app('auth')->forgetGuards();
    $this->withToken($second['access_token'])->getJson('/api/v1/auth/me')->assertUnauthorized();
});

it('revokes access and refresh tokens on logout', function () {
    $user = User::factory()->create(['password' => 'Password123']);
    $tokens = tokensFor($user);

    $this->withToken($tokens['access_token'])->postJson('/api/v1/auth/logout')->assertNoContent();

    app('auth')->forgetGuards();
    $this->withToken($tokens['access_token'])->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $tokens['refresh_token']])->assertUnauthorized();
});

it('rate limits login attempts', function () {
    $payload = ['email' => 'a@example.com', 'password' => 'whatever1'];

    foreach (range(1, 5) as $_) {
        $this->postJson('/api/v1/auth/login', $payload)->assertUnauthorized();
    }

    $this->postJson('/api/v1/auth/login', $payload)->assertStatus(429);
});
