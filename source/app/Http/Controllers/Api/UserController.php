<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    // Daftar seluruh pengguna hanya tersedia bagi creator.
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::query()->orderBy('id')->paginate(10));
    }

    // Pengguna biasa hanya boleh melihat profilnya sendiri; creator boleh melihat semua.
    public function show(User $user): UserResource|JsonResponse
    {
        if (! $this->canAccess($user)) {
            return response()->json([
                'message' => 'Anda tidak boleh melihat profil pengguna lain.',
            ], 403);
        }

        return new UserResource($user->load('media'));
    }

    private function canAccess(User $user): bool
    {
        $currentUser = auth('api')->user();

        return $currentUser
            && ($currentUser->role === 'creator' || $currentUser->getKey() === $user->getKey());
    }
}
