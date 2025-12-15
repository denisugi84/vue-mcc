<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;

class HelpCenterController extends Controller
{
    public function index(): JsonResponse
    {
        $articles = [
            ['id' => 1, 'title' => 'Getting Started Guide', 'category' => 'Basics', 'content' => 'Learn how to get started with our platform.', 'views' => 1250],
            ['id' => 2, 'title' => 'Billing & Payments', 'category' => 'Billing', 'content' => 'Information about billing and payment options.', 'views' => 890],
            ['id' => 3, 'title' => 'Account Settings', 'category' => 'Account', 'content' => 'Manage your account settings and preferences.', 'views' => 645],
        ];
        return response()->json([
            'allArticles' => $articles,
            'categories' => ['Basics', 'Billing', 'Account', 'Support'],
        ], 200);
    }
}
