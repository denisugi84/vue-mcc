<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Product;
use App\Models\Order;

class EcommerceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::query();

        if ($request->has('q')) {
            $q = $request->query('q');
            $query->where('product_name', 'like', "%$q%")
                  ->orWhere('product_brand', 'like', "%$q%");
        }

        if ($request->has('category')) {
            $query->where('category', $request->query('category'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->has('stock')) {
            $query->where('stock', $request->query('stock') === 'true');
        }

        $page = $request->query('page', 1);
        $itemsPerPage = $request->query('itemsPerPage', 10);

        $total = $query->count();
        $products = $query->paginate($itemsPerPage, ['*'], 'page', $page);

        return response()->json([
            'products' => $products->items(),
            'total' => $total,
        ], 200);
    }

    public function show($id): JsonResponse
    {
        $product = Product::findOrFail($id);
        return response()->json(['data' => $product], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_name' => 'required|string',
            'category' => 'required|string',
            'sku' => 'required|unique:products',
            'price' => 'required|string',
            'qty' => 'required|integer',
            'status' => 'required|string',
        ]);

        $product = Product::create($validated);
        return response()->json(['data' => $product], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $product = Product::findOrFail($id);
        $product->update($request->all());
        return response()->json(['data' => $product], 200);
    }

    public function destroy($id): JsonResponse
    {
        Product::findOrFail($id)->delete();
        return response()->json(null, 204);
    }

    public function getOrders(Request $request): JsonResponse
    {
        $page = $request->query('page', 1);
        $itemsPerPage = $request->query('itemsPerPage', 10);

        $orders = Order::with(['customer', 'msao'])
                       ->paginate($itemsPerPage, ['*'], 'page', $page);

        return response()->json([
            'orders' => $orders->items(),
            'total' => $orders->total(),
        ], 200);
    }

    public function showOrder($id): JsonResponse
    {
        $order = Order::with(['customer', 'msao'])->findOrFail($id);
        return response()->json(['data' => $order], 200);
    }

    public function deleteOrder($id): JsonResponse
    {
        Order::findOrFail($id)->delete();
        return response()->json(null, 204);
    }
}
