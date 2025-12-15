<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use App\Models\Aircraft;

class AircraftController extends Controller
{
    public function index(): JsonResponse
    {
        $aircrafts = Aircraft::select('id', 'registration', 'type')
            ->where('status', 1)
            ->orderBy('registration')
            ->get()
            ->map(function ($aircraft) {
                return [
                    'value' => $aircraft->id,
                    'title' => $aircraft->registration . ' - ' . $aircraft->type,
                ];
            });

        return response()->json(['data' => $aircrafts], 200);
    }
}
