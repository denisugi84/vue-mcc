<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;

class FaqController extends Controller
{
    public function index(): JsonResponse
    {
        $faqs = [
            ['id' => 1, 'question' => 'How to get started?', 'answer' => 'You can get started by creating an account on our platform.'],
            ['id' => 2, 'question' => 'What payment methods do you accept?', 'answer' => 'We accept credit cards, debit cards, and PayPal.'],
            ['id' => 3, 'question' => 'How long does delivery take?', 'answer' => 'Delivery typically takes 3-5 business days.'],
        ];
        return response()->json(['data' => $faqs], 200);
    }
}
