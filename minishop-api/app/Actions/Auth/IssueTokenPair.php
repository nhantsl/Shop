<?php

namespace App\Actions\Auth;

use App\Models\RefreshToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IssueTokenPair
{
    /** @return array{token_type: string, access_token: string, expires_in: int, refresh_token: string} */
    public function handle(User $user, ?string $familyId = null): array
    {
        $minutes = config('auth_tokens.access_ttl_minutes');
        $plainRefresh = Str::random(64);

        return DB::transaction(function () use ($user, $familyId, $minutes, $plainRefresh) {
            $access = $user->createToken('access', ['*'], now()->addMinutes($minutes));

            RefreshToken::create([
                'user_id' => $user->id,
                'access_token_id' => $access->accessToken->id,
                'family_id' => $familyId ?? (string) Str::uuid(),
                'token_hash' => hash('sha256', $plainRefresh),
                'expires_at' => now()->addDays(config('auth_tokens.refresh_ttl_days')),
            ]);

            return [
                'token_type' => 'Bearer',
                'access_token' => $access->plainTextToken,
                'expires_in' => $minutes * 60,
                'refresh_token' => $plainRefresh,
            ];
        });
    }
}
