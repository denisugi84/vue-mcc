<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\CalendarEvent;

class CalendarController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = CalendarEvent::query();

        if ($request->has('calendars')) {
            $calendars = $request->query('calendars');
            $query->whereIn('calendar', $calendars);
        }

        $events = $query->get();
        return response()->json($events, 200);
    }

    public function show($id): JsonResponse
    {
        $event = CalendarEvent::findOrFail($id);
        return response()->json(['data' => $event], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'start_date' => 'required|datetime',
            'end_date' => 'required|datetime',
            'calendar' => 'required|string',
        ]);

        $event = CalendarEvent::create($validated);
        return response()->json(['data' => $event], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $event = CalendarEvent::findOrFail($id);
        $event->update($request->all());
        return response()->json(['data' => $event], 200);
    }

    public function destroy($id): JsonResponse
    {
        CalendarEvent::findOrFail($id)->delete();
        return response()->json(null, 204);
    }
}
