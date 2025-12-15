<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\UserApp;

class UsersController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $page = $request->query('page', 1);
        $itemsPerPage = $request->query('itemsPerPage', 10);

        $query = UserApp::with(['role', 'unit']);

        // Apply filters
        if ($request->has('role') && $request->query('role') !== null) {
            $query->where('role_id', $request->query('role'));
        }

        if ($request->has('unit') && $request->query('unit') !== null) {
            $query->where('unit_id', $request->query('unit'));
        }

        if ($request->has('status') && $request->query('status') !== null) {
            $query->where('status', $request->query('status'));
        }

        if ($request->has('q') && $request->query('q') !== null) {
            $searchTerm = $request->query('q');
            $query->where(function($q) use ($searchTerm) {
                $q->where('full_name', 'like', '%' . $searchTerm . '%')
                  ->orWhere('username', 'like', '%' . $searchTerm . '%')
                  ->orWhere('email', 'like', '%' . $searchTerm . '%');
            });
        }

        $users = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        // Add avatar and format role/unit names
        $usersWithAvatar = collect($users->items())->map(function ($user) {
            $userData = $user->toArray();
            $userData['avatar'] = 'https://talentlead.gmf-aeroasia.co.id/images/avatar/' . $user->username . '.jpg';
            $userData['role'] = $user->role ? $user->role->name : null;
            $userData['unit'] = $user->unit ? $user->unit->name : null;
            // Remove role_id and unit_id from response
            unset($userData['role_id']);
            unset($userData['unit_id']);
            return $userData;
        });

        return response()->json([
            'users' => $usersWithAvatar,
            'total' => $users->total(),
        ], 200);
    }

    public function show($id): JsonResponse
    {
        $user = UserApp::with(['role', 'unit'])->findOrFail($id);
        $userData = $user->toArray();
        $userData['avatar'] = 'https://talentlead.gmf-aeroasia.co.id/images/avatar/' . $user->username . '.jpg';
        $userData['role'] = $user->role ? $user->role->name : null;
        $userData['unit'] = $user->unit ? $user->unit->name : null;
        unset($userData['role_id']);
        unset($userData['unit_id']);
        return response()->json(['data' => $userData], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'full_name' => 'required|string',
            'email' => 'required|email|unique:users',
            'username' => 'required|string|unique:users',
            'password' => 'nullable|string|min:6',
            'unit_id' => 'nullable|exists:units,id',
            'company' => 'nullable|string',
            'role_id' => 'nullable|exists:roles,id',
            'status' => 'nullable|integer',
        ]);

        // Set default password if not provided (username as password)
        if (!isset($validated['password']) || empty($validated['password'])) {
            $validated['password'] = bcrypt($validated['username']);
        } else {
            $validated['password'] = bcrypt($validated['password']);
        }

        $user = UserApp::create($validated);
        $user->load(['role', 'unit']);
        $userData = $user->toArray();
        $userData['role'] = $user->role ? $user->role->name : null;
        $userData['unit'] = $user->unit ? $user->unit->name : null;
        unset($userData['role_id']);
        unset($userData['unit_id']);
        return response()->json(['data' => $userData], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $user = UserApp::findOrFail($id);
        
        $validated = $request->validate([
            'full_name' => 'sometimes|string',
            'email' => 'sometimes|email|unique:users,email,' . $id,
            'username' => 'sometimes|string|unique:users,username,' . $id,
            'password' => 'nullable|string|min:6',
            'unit_id' => 'nullable|exists:units,id',
            'company' => 'nullable|string',
            'role_id' => 'nullable|exists:roles,id',
            'status' => 'nullable|integer',
        ]);
        
        // Hash password if provided
        if (isset($validated['password']) && !empty($validated['password'])) {
            $validated['password'] = bcrypt($validated['password']);
        } else {
            // Don't update password if not provided
            unset($validated['password']);
        }
        
        $user->update($validated);
        $user->refresh();
        $user->load(['role', 'unit']);
        $userData = $user->toArray();
        $userData['role'] = $user->role ? $user->role->name : null;
        $userData['unit'] = $user->unit ? $user->unit->name : null;
        unset($userData['role_id']);
        unset($userData['unit_id']);
        
        return response()->json(['data' => $userData], 200);
    }

    public function destroy($id): JsonResponse
    {
        UserApp::findOrFail($id)->delete();
        return response()->json(null, 204);
    }
}
