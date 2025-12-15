<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class LogisticsController extends Controller
{
    private $shipments = [
        ['id' => 1, 'trackingNumber' => 'TRACK001', 'status' => 'delivered', 'from' => 'New York', 'to' => 'Los Angeles', 'date' => '2024-12-01'],
        ['id' => 2, 'trackingNumber' => 'TRACK002', 'status' => 'in_transit', 'from' => 'Chicago', 'to' => 'Houston', 'date' => '2024-12-02'],
        ['id' => 3, 'trackingNumber' => 'TRACK003', 'status' => 'pending', 'from' => 'Boston', 'to' => 'Miami', 'date' => '2024-12-03'],
    ];

    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->shipments], 200);
    }

    public function show($id): JsonResponse
    {
        $shipment = collect($this->shipments)->firstWhere('id', $id);
        return response()->json(['data' => $shipment], 200);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json(['data' => null], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        return response()->json(['data' => null], 200);
    }

    public function destroy($id): JsonResponse
    {
        return response()->json(null, 204);
    }
}
