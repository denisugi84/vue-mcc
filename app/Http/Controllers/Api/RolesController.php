<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use App\Models\Role;

class RolesController extends Controller
{
    public function index(): JsonResponse
    {
        $roles = Role::all();
        return response()->json(['data' => $roles], 200);
    }
}
