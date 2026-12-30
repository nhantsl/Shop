<?php

namespace App\Actions\Auth;

use App\Models\RefreshToken;
use Illuminate\Auth\AuthenticationException;
use Laravel\Sanctum\PersonalAccessToken;

class RotateRefreshToken
{
    public function __construct(
        private IssueTokenPair $issue,
        private RevokeTokens $revoke,
    ) {}

    public function handle(string $plain): array
    {
        $token = RefreshToken::where('token_hash', hash('sha256', $plain))->first();

        if (! $token) {
            throw new AuthenticationException('Refresh token không hợp lệ.');
        }

        // Token đã dùng mà bị gửi lại: nghi bị đánh cắp, thu hồi cả family.
        if ($token->revoked_at !== null) {
            $this->revoke->family($token->family_id);
            throw new AuthenticationException('Refresh token không hợp lệ.');
        }

        if ($token->expires_at->isPast()) {
            throw new AuthenticationException('Refresh token đã hết hạn.');
        }

        // UPDATE nguyên tử: nếu hai request cùng lúc, chỉ một request thắng.
        $claimed = RefreshToken::whereKey($token->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);

        if ($claimed === 0) {
            $this->revoke->family($token->family_id);
            throw new AuthenticationException('Refresh token không hợp lệ.');
        }

        PersonalAccessToken::whereKey($token->access_token_id)->delete();

        return $this->issue->handle($token->user, $token->family_id);
    }
}
