<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\UserLoginRequest;
use App\Models\User;
use App\Utils\Helper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        return Helper::ApiResponse('registration success', $this->withToken($user), 201);
    }

    public function login(UserLoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::where('phone', $data['phone'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return Helper::ApiResponse('Incorrect phone number or password.', [], 404, false);
        }

        return Helper::ApiResponse('login success', $this->withToken($user));
    }

    public function me(Request $request): JsonResponse
    {
        return Helper::ApiResponse('', $request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return Helper::ApiResponse('logout success');
    }

    public function getUserByToken($token)
    {
        $token = PersonalAccessToken::findToken($token);
        if ($token) {
            return Helper::ApiResponse('', $token->tokenable);
        } else {
            return Helper::ApiResponse('', [], 404, false);
        }
    }

    /**
     * The user's attributes plus a new API token.
     *
     * @return array<string, mixed>
     */
    private function withToken(User $user): array
    {
        return [...$user->toArray(), 'token' => $user->createToken('MyApp')->plainTextToken];
    }
}
