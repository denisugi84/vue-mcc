<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StatusMsao;
use Illuminate\Http\JsonResponse;

class StatusMsaoController extends Controller
{
    public function index(): JsonResponse
    {
        $statuses = StatusMsao::orderBy('id')->get();

        return response()->json([
            'data' => $statuses
        ]);
    }
}
