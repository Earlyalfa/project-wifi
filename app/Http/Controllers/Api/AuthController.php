<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $validated['email'])->first();
        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau kata sandi tidak valid.',
            ], 422);
        }

        if ($user->status !== 'aktif') {
            return response()->json([
                'message' => 'Akun sedang nonaktif. Hubungi administrator.',
            ], 403);
        }

        $token = $user->createToken($validated['device_name'] ?? 'react-native')->plainTextToken;
        $userData = $this->userData($user);

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token,
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $userData,
            'data' => [
                'token' => $token,
                'access_token' => $token,
                'token_type' => 'Bearer',
                'user' => $userData,
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => ['user' => $this->userData($request->user())]]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json(['message' => 'Logout berhasil.']);
    }

    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
             'role' => $user->role,
            'status' => $user->status,
            'no_hp' => $user->no_hp,
            'alamat' => $user->alamat,
            'foto_profil' => $user->foto_profil ? asset('storage/'.$user->foto_profil) : null,
        ];
    }
}
