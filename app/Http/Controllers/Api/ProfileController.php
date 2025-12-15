<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\UserApp;

class ProfileController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tab = $request->query('tab', 'profile');
        $userId = auth()->id() ?? 1;
        $user = UserApp::findOrFail($userId);

        $data = [
            'profile' => $user,
            'connections' => UserApp::where('id', '!=', $userId)->get(),
            'team' => UserApp::where('role', '!=', 'admin')->limit(5)->get(),
            'projects' => [
                ['id' => 1, 'name' => 'Vue.js Dashboard', 'status' => 'active'],
                ['id' => 2, 'name' => 'Laravel API', 'status' => 'completed'],
            ],
        ];

        return response()->json($data, 200);
    }
}
