<?php

namespace App\Actions\Auth;

use Illuminate\Support\Facades\Password;

class SendPasswordResetLink
{
    public function handle(string $email): void
    {
        // Bỏ qua kết quả: caller luôn trả cùng một thông báo.
        Password::sendResetLink(['email' => $email]);
    }
}
