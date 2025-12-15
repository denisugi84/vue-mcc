<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use App\Models\Order;

class DatatableController extends Controller
{
    public function index(): JsonResponse
    {
        $orders = Order::with(['customer', 'msao'])->get();
        return response()->json(['data' => $orders], 200);
    }
}
