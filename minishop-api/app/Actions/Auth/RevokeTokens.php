<?php

namespace App\Actions\Auth;

use App\Models\RefreshToken;
use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

class RevokeTokens
{
    public function family(string $familyId): void
    {
        $accessIds = RefreshToken::where('family_id', $familyId)->pluck('access_token_id')->filter();

        PersonalAccessToken::whereIn('id', $accessIds)->delete();
        RefreshToken::where('family_id', $familyId)->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }

    public function allForUser(User $user): void
    {
        $user->tokens()->delete();
        RefreshToken::where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }
}
