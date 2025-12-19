<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Role;

class RolesController extends Controller
{
    public function index(): JsonResponse
    {
        $roles = Role::with('users')->get();
        return response()->json(['data' => $roles], 200);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'permissions' => 'sometimes|array',
            'permissions.*.name' => 'required_with:permissions|string',
            'permissions.*.read' => 'nullable|boolean',
            'permissions.*.write' => 'nullable|boolean',
            'permissions.*.create' => 'nullable|boolean',
        ]);

        $role = Role::findOrFail($id);
        $role->name = $request->input('name');

        // Log incoming payload for debugging
        Log::info('RolesController@update payload', $request->all());

        if ($request->has('permissions')) {
            $perms = $request->input('permissions');
            // Normalize permissions so read/write/create are booleans (default false)
            $normalized = array_map(function($p) {
                return [
                    'name' => $p['name'] ?? '',
                    'read' => isset($p['read']) ? (bool) $p['read'] : false,
                    'write' => isset($p['write']) ? (bool) $p['write'] : false,
                    'create' => isset($p['create']) ? (bool) $p['create'] : false,
                ];
            }, $perms);

            $role->permissions = $normalized;

            // Propagate ability rules to users of this role
            $abilityRules = [];
            foreach ($normalized as $perm) {
                $subject = $perm['name'] ?? null;
                if (!$subject) continue;
                if (!empty($perm['read'])) $abilityRules[] = ['action' => 'read', 'subject' => $subject];
                if (!empty($perm['write'])) $abilityRules[] = ['action' => 'update', 'subject' => $subject];
                if (!empty($perm['create'])) $abilityRules[] = ['action' => 'create', 'subject' => $subject];
            }

            // Update all users with this role to have the new ability rules
            if (!empty($abilityRules)) {
                \App\Models\UserApp::where('role_id', $role->id)->update(['ability_rules' => json_encode($abilityRules)]);
            }
        }

        $role->save();

        return response()->json(['data' => $role], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'sometimes|array',
            'permissions.*.name' => 'required_with:permissions|string',
            'permissions.*.read' => 'nullable|boolean',
            'permissions.*.write' => 'nullable|boolean',
            'permissions.*.create' => 'nullable|boolean',
        ]);

        // Log incoming payload for debugging
        Log::info('RolesController@store payload', $request->all());
        $role = new Role();
        $role->name = $request->input('name');
        if ($request->has('permissions')) {
            $perms = $request->input('permissions');
            $normalized = array_map(function($p) {
                return [
                    'name' => $p['name'] ?? '',
                    'read' => isset($p['read']) ? (bool) $p['read'] : false,
                    'write' => isset($p['write']) ? (bool) $p['write'] : false,
                    'create' => isset($p['create']) ? (bool) $p['create'] : false,
                ];
            }, $perms);
            $role->permissions = $normalized;
        }
        $role->save();
        return response()->json(['data' => $role], 201);
    }
}
