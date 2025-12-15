<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\KanbanBoard;
use App\Models\KanbanItem;
use App\Models\Msao;
use App\Models\StatusMsao;
use App\Models\Station;
use App\Models\MsaoStationDraft;
use Carbon\Carbon;

class KanbanController extends Controller
{
    public function index(): JsonResponse
    {
        // Build boards: left pool board for Open/Progress/Waiting DFP, then station boards
        $statusesToInclude = ['Open', 'Progress', 'Waiting DFP'];

        // Ensure the left pool board exists
        $poolBoard = KanbanBoard::firstOrCreate(
            ['title' => 'Pool'],
            ['title' => 'Pool']
        );

        // Create/ensure boards for each station exist (use station code as board title)
        $stations = Station::orderBy('code')->get();
        foreach ($stations as $station) {
            KanbanBoard::firstOrCreate(
                ['title' => $station->code],
                ['title' => $station->code]
            );
        }

        // Fetch all boards ordered by the `order` column (lower = earlier)
        $boards = KanbanBoard::orderBy('order', 'asc')->get();

        // Get all MSAOs with status in the pool statuses
        $msaos = Msao::with(['status', 'aircraft', 'category', 'creator'])
            ->whereHas('status', function($query) use ($statusesToInclude) {
                $query->whereIn('description', $statusesToInclude);
            })
            ->get();

        // Get existing drafts to place items on station boards
        $drafts = MsaoStationDraft::all()->keyBy('msao_id');

        // Convert MSAOs to kanban items format and assign to pool or station boards
        $items = [];
        foreach ($msaos as $msao) {
            $assignedBoardId = $poolBoard->id;

            if (isset($drafts[$msao->id])) {
                $draft = $drafts[$msao->id];
                // Find the board that matches station code
                $station = Station::find($draft->station_id);
                if ($station) {
                    $board = KanbanBoard::firstOrCreate(['title' => $station->code], ['title' => $station->code]);
                    $assignedBoardId = $board->id;
                }
            }

            $items[] = [
                'id' => $msao->id,
                'board_id' => $assignedBoardId,
                'title' => $msao->msao_number,
                'description' => $msao->description,
                'labels' => [$msao->category->name ?? 'Uncategorized'],
                'due_date' => $msao->create_date,
                'members' => [],
                'msao_data' => [
                    // Aircraft model stores registration in `registration`
                    'aircraft' => $msao->aircraft->registration ?? '',
                    'customer' => $msao->aircraft->customer->name ?? '',
                    'status' => $msao->status->description,
                    'category_code' => $msao->category->code ?? '',
                    'category_name' => $msao->category->name ?? '',
                    'pdf_path' => $msao->pdf_path,
                ],
            ];
        }

        // Attach items to their boards
        foreach ($boards as $board) {
            $boardItems = collect($items)->where('board_id', $board->id)->values();
            $board->items = $boardItems;
        }

        return response()->json([
            'boards' => $boards,
            'items' => $items,
        ], 200);
    }

    public function renameBoard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'boardId' => 'required|exists:kanban_boards,id',
            'newName' => 'required|string',
        ]);

        $board = KanbanBoard::findOrFail($validated['boardId']);
        $board->update(['title' => $validated['newName']]);

        return response()->json(null, 201);
    }

    public function deleteBoard($id): JsonResponse
    {
        KanbanBoard::findOrFail($id)->delete();
        return response()->json(null, 204);
    }

    public function addBoard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|unique:kanban_boards',
        ]);

        $board = KanbanBoard::create($validated);
        return response()->json(['data' => $board], 201);
    }

    public function addItem(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'board_id' => 'required|exists:kanban_boards,id',
            'title' => 'required|string',
            'description' => 'nullable|string',
        ]);

        $item = KanbanItem::create($validated);
        return response()->json(['data' => $item], 201);
    }

    public function updateItem(Request $request, $id): JsonResponse
    {
        $item = KanbanItem::findOrFail($id);
        $data = $request->all();

        // Convert camelCase to snake_case for database columns
        if (isset($data['dueDate'])) {
            $data['due_date'] = $data['dueDate'];
            unset($data['dueDate']);
        }

        $item->update($data);
        return response()->json(['data' => $item], 200);
    }

    public function deleteItem($id): JsonResponse
    {
        KanbanItem::findOrFail($id)->delete();
        return response()->json(null, 204);
    }

    public function updateItemState(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'boardId' => 'required|exists:kanban_boards,id',
            'ids' => 'required|array',
            'ids.*' => 'integer',
        ]);

        // Get the target board to determine the new status
        $board = KanbanBoard::findOrFail($validated['boardId']);
        
        $targetTitle = $board->title;

        // If target is a known status, update MSAO.status_id
        $status = StatusMsao::where('description', $targetTitle)->first();

        if ($status) {
            foreach ($validated['ids'] as $msaoId) {
                $msao = Msao::find($msaoId);
                if ($msao) {
                    $msao->update(['status_id' => $status->id]);
                }
            }

            return response()->json(['message' => 'MSAO status updated successfully'], 200);
        }

        // Otherwise, if target matches a station code, create or update a draft (do not modify msaos table)
        $station = Station::where('code', $targetTitle)->first();
        if ($station) {
            foreach ($validated['ids'] as $msaoId) {
                $draft = MsaoStationDraft::updateOrCreate(
                    ['msao_id' => $msaoId],
                    [
                        'station_id' => $station->id,
                        'planned_date' => Carbon::now()->toDateString(),
                        'created_by' => auth()->id() ?? null,
                    ]
                );
            }

            return response()->json(['message' => 'MSAO assigned to station draft successfully'], 200);
        }

        // If target is Pool, remove any existing draft for those msaos
        if (strtolower($targetTitle) === 'pool') {
            foreach ($validated['ids'] as $msaoId) {
                MsaoStationDraft::where('msao_id', $msaoId)->delete();
            }

            return response()->json(['message' => 'MSAO moved back to pool, drafts removed'], 200);
        }

        return response()->json(['error' => 'Invalid target board'], 400);
    }

    public function updateBoardState(Request $request): JsonResponse
    {
        // Persist the order of boards sent from the frontend.
        // Expecting a JSON array of board IDs in desired order.
        $data = $request->all();

        if (!is_array($data)) {
            return response()->json(['error' => 'Invalid payload, expected array of board ids'], 400);
        }

        foreach ($data as $idx => $boardId) {
            KanbanBoard::where('id', $boardId)->update(['order' => $idx]);
        }

        return response()->json(['message' => 'Board order persisted'], 200);
    }
}
