<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;

class EmailController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => []]);
    }
}
