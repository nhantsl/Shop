<?php

namespace App\Actions\Auth;

use App\Exceptions\SocialLoginException;
use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as SocialiteUser;

class ResolveSocialUser
{
    public function __construct(private RevokeTokens $revoke) {}

    public function handle(string $provider, SocialiteUser $social): User
    {
        $account = SocialAccount::where('provider', $provider)
            ->where('provider_user_id', $social->getId())
            ->first();

        if ($account) {
            return $account->user;
        }

        $email = $social->getEmail() ? Str::lower($social->getEmail()) : null;

        if (! $email) {
            throw new SocialLoginException('email_required');
        }

        // Chỉ tin cờ xác thực email của Google; Facebook coi như chưa xác thực.
        $emailVerified = $provider === 'google'
            && filter_var($social->user['email_verified'] ?? false, FILTER_VALIDATE_BOOL);

        return DB::transaction(function () use ($provider, $social, $email, $emailVerified) {
            $user = User::where('email', $email)->first();

            if ($user) {
                if (! $emailVerified) {
                    throw new SocialLoginException('email_in_use');
                }

                if (! $user->hasVerifiedEmail()) {
                    // Chống pre-hijacking: tài khoản chưa xác thực có thể do người khác
                    // tạo bằng email này, nên vô hiệu mật khẩu và mọi phiên đăng nhập cũ.
                    $user->forceFill(['password' => null])->save();
                    $this->revoke->allForUser($user);
                    $user->markEmailAsVerified();
                }
            } else {
                $user = User::create([
                    'name' => $social->getName() ?: Str::before($email, '@'),
                    'email' => $email,
                    'password' => null,
                ]);

                $emailVerified ? $user->markEmailAsVerified() : event(new Registered($user));
            }

            $user->socialAccounts()->create([
                'provider' => $provider,
                'provider_user_id' => $social->getId(),
            ]);

            return $user;
        });
    }
}
