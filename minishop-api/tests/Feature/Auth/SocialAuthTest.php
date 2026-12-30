<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as SocialiteUser;

function socialUser(string $id, ?string $email, bool $verified = true): SocialiteUser
{
    return (new SocialiteUser)
        ->setRaw(['email_verified' => $verified])
        ->map(['id' => $id, 'name' => 'An', 'email' => $email]);
}

function fakeSocialite(string $provider, SocialiteUser $user): void
{
    $driver = Mockery::mock(AbstractProvider::class);
    $driver->shouldReceive('stateless')->andReturnSelf();
    $driver->shouldReceive('with')->andReturnSelf();
    $driver->shouldReceive('redirect')->andReturn(redirect('https://provider.test/auth'));
    $driver->shouldReceive('user')->andReturn($user);

    Socialite::shouldReceive('driver')->with($provider)->andReturn($driver);
}

function socialCallback(string $provider = 'google'): TestResponse
{
    Cache::put('social_state:state-123', $provider, now()->addMinutes(5));

    return test()->get("/api/v1/auth/{$provider}/callback?state=state-123&code=abc");
}

function redirectQuery(TestResponse $response): array
{
    parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

    return $query;
}

it('redirects to the provider and rejects unsupported providers', function () {
    fakeSocialite('google', socialUser('g1', 'a@gmail.com'));

    $this->get('/api/v1/auth/google/redirect')->assertRedirect('https://provider.test/auth');
    $this->get('/api/v1/auth/github/redirect')->assertNotFound();
});

it('rejects a callback with an unknown state', function () {
    $response = $this->get('/api/v1/auth/google/callback?state=bad&code=abc');

    expect(redirectQuery($response))->toHaveKey('error', 'invalid_state');
});

it('creates a verified user on first Google login and exchanges the one-time code', function () {
    fakeSocialite('google', socialUser('g1', 'New@Gmail.com'));

    $query = redirectQuery(socialCallback());
    $user = User::firstWhere('email', 'new@gmail.com');

    expect($query)->toHaveKey('code')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->password)->toBeNull()
        ->and($user->socialAccounts)->toHaveCount(1);

    $this->postJson('/api/v1/auth/social/exchange', ['code' => $query['code']])
        ->assertOk()
        ->assertJsonPath('user.email', 'new@gmail.com')
        ->assertJsonStructure(['tokens' => ['access_token', 'refresh_token']]);

    $this->postJson('/api/v1/auth/social/exchange', ['code' => $query['code']])->assertUnauthorized();
});

it('logs in an already linked account without creating a new user', function () {
    $user = User::factory()->create();
    $user->socialAccounts()->create(['provider' => 'google', 'provider_user_id' => 'g1']);
    fakeSocialite('google', socialUser('g1', $user->email));

    expect(redirectQuery(socialCallback()))->toHaveKey('code')
        ->and(User::count())->toBe(1);
});

it('links a Google-verified email to an existing verified account', function () {
    $user = User::factory()->create(['email' => 'an@gmail.com']);
    fakeSocialite('google', socialUser('g2', 'an@gmail.com'));

    socialCallback();

    expect($user->socialAccounts()->count())->toBe(1)
        ->and(User::count())->toBe(1);
});

it('disables the password and sessions of an unverified account when linking', function () {
    $user = User::factory()->unverified()->create(['email' => 'an@gmail.com', 'password' => 'AttackerPass1']);
    $old = tokensFor($user, 'AttackerPass1');
    fakeSocialite('google', socialUser('g2', 'an@gmail.com'));

    socialCallback();

    expect($user->fresh()->password)->toBeNull()
        ->and($user->fresh()->hasVerifiedEmail())->toBeTrue();

    $this->postJson('/api/v1/auth/refresh', ['refresh_token' => $old['refresh_token']])->assertUnauthorized();
});

it('refuses to link a Facebook email to an existing account', function () {
    User::factory()->create(['email' => 'an@example.com']);
    fakeSocialite('facebook', socialUser('f1', 'an@example.com', verified: false));

    expect(redirectQuery(socialCallback('facebook')))->toHaveKey('error', 'email_in_use');
});

it('creates an unverified user for Facebook and sends a verification email', function () {
    Notification::fake();
    fakeSocialite('facebook', socialUser('f1', 'fb@example.com', verified: false));

    socialCallback('facebook');
    $user = User::firstWhere('email', 'fb@example.com');

    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('reports a missing email from the provider', function () {
    fakeSocialite('facebook', socialUser('f2', null, verified: false));

    expect(redirectQuery(socialCallback('facebook')))->toHaveKey('error', 'email_required');
});

it('rejects an invalid exchange code', function () {
    $this->postJson('/api/v1/auth/social/exchange', ['code' => str_repeat('a', 64)])->assertUnauthorized();
});
