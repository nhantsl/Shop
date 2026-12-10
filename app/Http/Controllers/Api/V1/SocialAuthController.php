<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\IssueTokenPair;
use App\Actions\Auth\ResolveSocialUser;
use App\Actions\Auth\SocialLoginCode;
use App\Exceptions\SocialLoginException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ExchangeSocialCodeRequest;
use App\Http\Resources\UserResource;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public function redirect(string $provider): RedirectResponse
    {
        $state = Str::random(40);
        Cache::put("social_state:{$state}", $provider, now()->addMinutes(10));

        return Socialite::driver($provider)->stateless()->with(['state' => $state])->redirect();
    }

    public function callback(
        Request $request,
        string $provider,
        ResolveSocialUser $resolve,
        SocialLoginCode $codes,
    ): RedirectResponse {
        $target = rtrim(config('app.frontend_url'), '/').'/auth/callback';

        if (Cache::pull('social_state:'.$request->query('state')) !== $provider) {
            return redirect($target.'?error=invalid_state');
        }

        try {
            $social = Socialite::driver($provider)->stateless()->user();
            $user = $resolve->handle($provider, $social);
        } catch (SocialLoginException $e) {
            return redirect($target.'?error='.$e->reason);
        } catch (Exception $e) {
            report($e);   // provider từ chối, mã hết hạn, lỗi mạng...

            return redirect($target.'?error=provider_error');
        }

        return redirect($target.'?code='.$codes->issue($user));
    }

    public function exchange(
        ExchangeSocialCodeRequest $request,
        SocialLoginCode $codes,
        IssueTokenPair $issue,
    ): JsonResponse {
        $user = $codes->redeem($request->validated('code'));

        return response()->json([
            'user' => new UserResource($user),
            'tokens' => $issue->handle($user),
        ]);
    }
}
