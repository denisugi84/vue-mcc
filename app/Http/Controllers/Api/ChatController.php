<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Chat;
use App\Models\Message;

class ChatController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = auth()->id() ?? 1;
        $chats = Chat::where('user_id', $userId)
                     ->with(['contact', 'messages'])
                     ->get();

        return response()->json(['data' => $chats], 200);
    }

    public function show($id): JsonResponse
    {
        $chat = Chat::with('messages')->findOrFail($id);
        return response()->json(['data' => $chat], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'contact_id' => 'required|exists:users,id',
        ]);

        $chat = Chat::firstOrCreate($validated);
        return response()->json(['data' => $chat], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $chat = Chat::findOrFail($id);
        $chat->update($request->all());
        return response()->json(['data' => $chat], 200);
    }

    public function destroy($id): JsonResponse
    {
        Chat::findOrFail($id)->delete();
        return response()->json(null, 204);
    }

    public function getChat($userId): JsonResponse
    {
        $currentUserId = auth()->id() ?? 1;
        $chat = Chat::where('user_id', $currentUserId)
                    ->where('contact_id', $userId)
                    ->with('messages')
                    ->firstOrFail();

        return response()->json(['data' => $chat], 200);
    }
}
