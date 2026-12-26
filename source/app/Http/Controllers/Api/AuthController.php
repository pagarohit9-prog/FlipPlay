<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        // Role tidak pernah diambil dari request. Migration memberi nilai default "user".
        $user = User::create($request->safe()->only(['name', 'email', 'password']));

        return (new UserResource($user))
            ->additional(['message' => 'Registrasi berhasil.'])
            ->response()
            ->setStatusCode(201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $token = auth('api')->attempt($credentials);

        if (! $token) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], 401);
        }

        return response()->json([
            'message' => 'Login berhasil.',
            'data' => new UserResource(auth('api')->user()),
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ], 200);
    }

    public function me(): UserResource
    {
        return new UserResource(auth('api')->user());
    }

    public function logout(): JsonResponse
    {
        // JWT dimasukkan ke blacklist sehingga token tidak dapat dipakai kembali.
        auth('api')->logout();

        return response()->json([
            'message' => 'Logout berhasil.',
        ], 200);
    }
}
