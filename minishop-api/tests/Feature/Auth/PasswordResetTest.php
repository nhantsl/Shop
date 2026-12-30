<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('answers the same way for known and unknown emails', function () {
    Notification::fake();
    $user = User::factory()->create();

    $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])
        ->assertOk()->json('message');
    $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.com'])
        ->assertOk()->json('message');

    expect($known)->toBe($unknown);
    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertCount(1);
});

it('resets the password and revokes all existing sessions', function () {
    $user = User::factory()->create(['password' => 'OldPassword1']);
    $old = tokensFor($user, 'OldPassword1');

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'NewPassword1',
    ])->assertOk();

    $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'NewPassword1'])->assertOk();
    $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'OldPassword1'])->assertUnauthorized();
    $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $old['refresh_token']])->assertUnauthorized();
});

it('rejects invalid and reused reset tokens', function () {
    $user = User::factory()->create();
    $payload = [
        'token' => Password::createToken($user),
        'email' => $user->email,
        'password' => 'NewPassword1',
    ];

    $this->postJson('/api/v1/auth/reset-password', ['token' => 'bad'] + $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('email');

    $this->postJson('/api/v1/auth/reset-password', $payload)->assertOk();
    $this->postJson('/api/v1/auth/reset-password', $payload)->assertUnprocessable();
});
