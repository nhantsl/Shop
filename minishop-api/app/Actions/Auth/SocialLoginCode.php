<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SocialLoginCode
{
    public function issue(User $user): string
    {
        $code = Str::random(64);

        Cache::put($this->key($code), $user->id, now()->addSeconds(60));

        return $code;
    }

    public function redeem(string $code): User
    {
        $userId = Cache::pull($this->key($code));   // dùng một lần
        $user = $userId ? User::find($userId) : null;

        if (! $user) {
            throw new AuthenticationException('Mã đăng nhập không hợp lệ hoặc đã hết hạn.');
        }

        return $user;
    }

    private function key(string $code): string
    {
        return 'social_code:'.hash('sha256', $code);
    }
}
