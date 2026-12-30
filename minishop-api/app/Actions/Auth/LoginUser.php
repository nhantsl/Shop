<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;

class LoginUser
{
    public function __construct(private IssueTokenPair $issue) {}

    /** @return array{user: User, tokens: array} */
    public function handle(string $email, string $password): array
    {
        $user = User::where('email', $email)->first();

        // Cùng một thông báo cho "sai email" và "sai mật khẩu" (không lộ email nào tồn tại).
        // Tài khoản chỉ đăng nhập social có password = null nên không đăng nhập bằng mật khẩu được.
        if (! $user || $user->password === null || ! Hash::check($password, $user->password)) {
            throw new AuthenticationException('Email hoặc mật khẩu không đúng.');
        }

        return ['user' => $user, 'tokens' => $this->issue->handle($user)];
    }
}
