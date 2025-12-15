<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Invoice;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $page = $request->query('page', 1);
        $itemsPerPage = $request->query('itemsPerPage', 10);

        $invoices = Invoice::with('client')->paginate($itemsPerPage, ['*'], 'page', $page);

        return response()->json([
            'invoices' => $invoices->items(),
            'total' => $invoices->total(),
        ], 200);
    }

    public function show($id): JsonResponse
    {
        $invoice = Invoice::with('client')->findOrFail($id);
        return response()->json(['data' => $invoice], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'invoice_number' => 'required|string|unique:invoices',
            'client_id' => 'required|exists:users,id',
            'title' => 'nullable|string',
            'total_price' => 'nullable|string',
            'status' => 'nullable|string',
        ]);

        $invoice = Invoice::create($validated);
        return response()->json(['data' => $invoice], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);
        $invoice->update($request->all());
        return response()->json(['data' => $invoice], 200);
    }

    public function destroy($id): JsonResponse
    {
        Invoice::findOrFail($id)->delete();
        return response()->json(null, 204);
    }
}
