<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;

function verificationUrl(User $user, array $overrides = []): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addHour(), array_merge([
        'id' => $user->id,
        'hash' => sha1($user->getEmailForVerification()),
    ], $overrides));
}

it('sends a verification email on registration', function () {
    Notification::fake();

    $this->postJson('/api/v1/auth/register', [
        'name' => 'An', 'email' => 'an@example.com', 'password' => 'Password123',
    ])->assertCreated();

    Notification::assertSentTo(User::first(), VerifyEmail::class);
});

it('verifies the email through the signed link and redirects to the frontend', function () {
    $user = User::factory()->unverified()->create();

    $this->get(verificationUrl($user))
        ->assertRedirect(config('app.frontend_url').'/email/verified');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('rejects unsigned links and links with a wrong hash', function () {
    $user = User::factory()->unverified()->create();

    $this->getJson("/api/v1/auth/email/verify/{$user->id}/".sha1($user->email))->assertForbidden();
    $this->getJson(verificationUrl($user, ['hash' => 'wrong']))->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('resends the verification email to unverified users', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/auth/email/resend')->assertOk();

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('does not resend to already verified users', function () {
    Notification::fake();
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/auth/email/resend')->assertOk();

    Notification::assertNothingSent();
});
