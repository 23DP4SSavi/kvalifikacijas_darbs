<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Board;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BoardController extends Controller
{
    private const COLUMNS = [
        ['key' => 'backlog', 'name' => 'Idejas', 'position' => 0],
        ['key' => 'todo', 'name' => 'Darāms', 'position' => 1],
        ['key' => 'in_progress', 'name' => 'Procesā', 'position' => 2],
        ['key' => 'done', 'name' => 'Pabeigts', 'position' => 3],
    ];

    public function index(Request $request): JsonResponse
    {
        $boards = Board::where('user_id', $request->user()->id)
            ->with(['columns', 'tasks.subtasks'])
            ->latest()
            ->get();

        return response()->json(['boards' => $boards]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'background' => ['nullable', 'in:forest,ocean,plum,terracotta,graphite'],
        ]);

        $board = DB::transaction(function () use ($request, $data) {
            $board = $request->user()->boards()->create($data + ['background' => $data['background'] ?? 'forest']);
            $board->columns()->createMany(self::COLUMNS);
            return $board;
        });

        return response()->json($board->load('columns', 'tasks.subtasks'), 201);
    }

    public function attachTask(Request $request, int $boardId, int $taskId): JsonResponse
    {
        $board = $request->user()->boards()->findOrFail($boardId);
        $task = $request->user()->tasks()->findOrFail($taskId);
        $data = $request->validate(['column' => ['required', 'in:backlog,todo,in_progress,done']]);
        $task->update([
            'board_id' => $board->id,
            'board_column' => $data['column'],
            'board_position' => $board->tasks()->where('board_column', $data['column'])->count(),
        ]);

        return response()->json($task->fresh('subtasks'));
    }

    public function moveTask(Request $request, int $boardId, int $taskId): JsonResponse
    {
        $board = $request->user()->boards()->findOrFail($boardId);
        $task = $board->tasks()->findOrFail($taskId);
        $data = $request->validate([
            'column' => ['required', 'in:backlog,todo,in_progress,done'],
            'position' => ['required', 'integer', 'min:0'],
        ]);
        $task->update(['board_column' => $data['column'], 'board_position' => $data['position'], 'status' => $data['column'] === 'done' ? 'completed' : ($data['column'] === 'in_progress' ? 'in_progress' : 'not_started')]);

        return response()->json($task->fresh('subtasks'));
    }

    public function destroy(Request $request, int $boardId): JsonResponse
    {
        $board = $request->user()->boards()->findOrFail($boardId);
        $board->tasks()->update(['board_id' => null]);
        $board->delete();
        return response()->json(['message' => 'Dēlis dzēsts.']);
    }
}
