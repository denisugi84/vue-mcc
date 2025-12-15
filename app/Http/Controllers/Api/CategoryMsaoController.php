<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CategoryMsao;
use Illuminate\Http\JsonResponse;

class CategoryMsaoController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = CategoryMsao::where('status', 1)
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $categories
        ]);
    }
}
