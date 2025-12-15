<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Product;
use App\Models\UserApp;
use App\Models\Invoice;

class AppBarSearchController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $q = $request->query('q', '');

        if (empty($q)) {
            return response()->json(['data' => []], 200);
        }

        $products = Product::where('product_name', 'like', "%$q%")->limit(5)->get();
        $users = UserApp::where('full_name', 'like', "%$q%")->limit(5)->get();
        $invoices = Invoice::where('invoice_number', 'like', "%$q%")->limit(5)->get();

        return response()->json([
            'data' => [
                'products' => $products,
                'users' => $users,
                'invoices' => $invoices,
            ],
        ], 200);
    }
}
