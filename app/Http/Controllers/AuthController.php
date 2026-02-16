<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Knuckles\Scribe\Attributes\Authenticated;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\ResponseField;
use Knuckles\Scribe\Attributes\ResponseFromApiResource;

#[Group('[ 1 - 身分驗證 ]')]
class AuthController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('auth:api', except: ['login']),
        ];
    }

    #[Endpoint('[ 1 - 001 ] 登入')]
    #[BodyParam('email', description: '使用者 Email', example: 'test@example.com')]
    #[BodyParam('password', description: '使用者密碼', example: 'password')]
    #[ResponseField('access_token')]
    #[ResponseField('token_type')]
    #[ResponseField('expires_in')]
    #[Response([
        'access_token' => 'api_token_1234567890',
        'token_type' => 'bearer',
        'expires_in' => 3600,
    ])]
    #[Response(status: 422, content: [
        'message' => 'The email field is required.',
        'errors' => [
            'email' => [
                'The email field is required.',
            ],
        ],
    ])]
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! $token = Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => [
                __('auth.failed'),
            ]]);
        }

        return $this->respondWithToken($token);
    }

    #[Endpoint('[ 1 - 002 ] 登出')]
    #[Authenticated()]
    #[Response(['message' => 'Successfully logged out'])]
    #[Response(status: 401, content: ['message' => 'Unauthenticated'])]
    public function logout()
    {
        Auth::logout();

        return response()->json(['message' => 'Successfully logged out']);
    }

    #[Endpoint('[ 1 - 003 ] 取得使用者資訊')]
    #[Authenticated()]
    #[ResponseFromApiResource(UserResource::class, User::class)]
    #[Response(status: 401, content: ['message' => 'Unauthenticated'])]
    public function me()
    {
        $user = Auth::user();

        return UserResource::make($user);
    }

    #[Endpoint('[ 1 - 004 ] 刷新 Token')]
    #[Authenticated()]
    #[ResponseField('access_token')]
    #[ResponseField('token_type')]
    #[ResponseField('expires_in')]
    #[Response([
        'access_token' => 'api_token_1234567890',
        'token_type' => 'bearer',
        'expires_in' => 3600,
    ])]
    #[Response(status: 401, content: ['message' => 'Unauthenticated'])]
    public function refresh()
    {
        return $this->respondWithToken(Auth::refresh());
    }

    /**
     * Get the token array structure.
     */
    protected function respondWithToken(string $token): JsonResponse
    {
        return response()->json([
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => Auth::factory()->getTTL() * 60,
        ]);
    }
}
