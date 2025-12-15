<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PermissionController extends Controller
{
    private $permissions = [
        ['id' => 1, 'name' => 'Read', 'assignedTo' => ['Admin', 'Editor', 'Viewer'], 'createdBy' => 'Admin'],
        ['id' => 2, 'name' => 'Create', 'assignedTo' => ['Admin', 'Editor'], 'createdBy' => 'Admin'],
        ['id' => 3, 'name' => 'Update', 'assignedTo' => ['Admin', 'Editor'], 'createdBy' => 'Admin'],
        ['id' => 4, 'name' => 'Delete', 'assignedTo' => ['Admin'], 'createdBy' => 'Admin'],
    ];

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->permissions], 200);
    }

    public function show($id): JsonResponse
    {
        $permission = collect($this->permissions)->firstWhere('id', $id);
        return response()->json(['data' => $permission], 200);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(['data' => null], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        return response()->json(['data' => null], 200);
    }

    public function destroy($id): JsonResponse
    {
        return response()->json(null, 204);
    }
}
