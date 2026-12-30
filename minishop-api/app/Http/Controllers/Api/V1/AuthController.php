<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\IssueTokenPair;
use App\Actions\Auth\LoginUser;
use App\Actions\Auth\LogoutUser;
use App\Actions\Auth\RegisterUser;
use App\Actions\Auth\RotateRefreshToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RefreshRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, RegisterUser $register, IssueTokenPair $issue): JsonResponse
    {
        $user = $register->handle($request->validated());

        return response()->json([
            'user' => new UserResource($user),
            'tokens' => $issue->handle($user),
        ], 201);
    }

    public function login(LoginRequest $request, LoginUser $login): JsonResponse
    {
        $result = $login->handle($request->validated('email'), $request->validated('password'));

        return response()->json([
            'user' => new UserResource($result['user']),
            'tokens' => $result['tokens'],
        ]);
    }

    public function refresh(RefreshRequest $request, RotateRefreshToken $rotate): JsonResponse
    {
        return response()->json(['tokens' => $rotate->handle($request->validated('refresh_token'))]);
    }

    public function logout(Request $request, LogoutUser $logout): Response
    {
        $logout->handle($request->user());

        return response()->noContent();
    }

    public function logoutAll(Request $request, LogoutUser $logout): Response
    {
        $logout->handle($request->user(), everywhere: true);

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
