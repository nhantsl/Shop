<?php

namespace App\Actions\Auth;

use App\Models\RefreshToken;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

class LogoutUser
{
    public function __construct(private RevokeTokens $revoke) {}

    public function handle(User $user, bool $everywhere = false): void
    {
        if ($everywhere) {
            $this->revoke->allForUser($user);

            return;
        }

        $current = $user->currentAccessToken();

        if ($current instanceof PersonalAccessToken) {
            $family = RefreshToken::where('access_token_id', $current->id)->value('family_id');

            $family ? $this->revoke->family($family) : $current->delete();
        }
    }
}
