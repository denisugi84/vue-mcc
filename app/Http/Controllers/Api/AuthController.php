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

        // If user has no explicit ability rules, attempt to derive them from role permissions
        $abilityRules = $user->ability_rules;

        // Treat placeholder or default test abilities (e.g. AclDemo) as empty so we can derive from role
        if (is_array($abilityRules) && count($abilityRules) === 1 && isset($abilityRules[0]['subject']) && $abilityRules[0]['subject'] === 'AclDemo') {
            \Log::info("AuthController@login: placeholder ability_rules found for user {$user->username}, deriving from role");
            $abilityRules = [];
        }

        // If ability rules are empty, attempt to derive from role relation or role name (handles seeded users with string 'role')
        if (empty($abilityRules)) {
            $role = $user->role;
            if (!$role && !empty($user->role)) {
                // If role relation not set, try to find by role name field (seeded users set 'role' string)
                $role = \App\Models\Role::where('name', $user->role)->first();
                if ($role) \Log::info("AuthController@login: resolved role by name for user {$user->username} -> role id {$role->id}");
            }

            if ($role && $role->permissions) {
                $abilityRules = [];
                foreach ($role->permissions as $perm) {
                    $subject = $perm['name'] ?? null;
                    if (!$subject) continue;
                    if (!empty($perm['read'])) $abilityRules[] = ['action' => 'read', 'subject' => $subject];
                    if (!empty($perm['write'])) $abilityRules[] = ['action' => 'update', 'subject' => $subject];
                    if (!empty($perm['create'])) $abilityRules[] = ['action' => 'create', 'subject' => $subject];
                }
                // If we derived nothing, fallback to manage all
                if (empty($abilityRules)) $abilityRules = [['action' => 'manage', 'subject' => 'all']];
            }
        }

        return response()->json([
            'accessToken' => $token,
            'userData' => $userData,
            'userAbilityRules' => $abilityRules ?? [['action' => 'manage', 'subject' => 'all']],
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
