<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\UserApp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string|min:6',
        ]);

        // Try to find user in both User and UserApp tables
        $user = User::where('username', $validated['username'])->first();
        
        // Fallback to UserApp if not found in User table
        if (!$user) {
            $user = UserApp::where('username', $validated['username'])->first();
        }

        if (!$user) {
            \Log::info('User not found: ' . $validated['username']);
            return response()->json([
                'errors' => ['username' => ['Invalid username or password']],
            ], 400);
        }

        if (!Hash::check($validated['password'], $user->password)) {
            \Log::info('Password mismatch for user: ' . $validated['username']);
            return response()->json([
                'errors' => ['username' => ['Invalid username or password']],
            ], 400);
        }

        $token = 'fake_jwt_token_' . $user->id . '_' . time();

        $userData = $user->toArray();
        unset($userData['password']);

        return response()->json([
            'accessToken' => $token,
            'userData' => $userData,
            'userAbilityRules' => $user->ability_rules ?? [['action' => 'manage', 'subject' => 'all']],
        ], 201);
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email|unique:users',
            'password' => 'required|string|min:6|confirmed',
            'name' => 'required|string',
        ]);

        $user = UserApp::create([
            'full_name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'username' => strtolower(str_replace(' ', '', $validated['name'])),
            'role' => 'user',
            'status' => 'active',
        ]);

        return response()->json(['message' => 'User registered successfully', 'data' => $user], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        return response()->json(['message' => 'Logged out successfully']);
    }
}
