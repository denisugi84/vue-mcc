<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use App\Models\Unit;

class UnitsController extends Controller
{
    public function index(): JsonResponse
    {
        $units = Unit::all();
        return response()->json(['data' => $units], 200);
    }
}
