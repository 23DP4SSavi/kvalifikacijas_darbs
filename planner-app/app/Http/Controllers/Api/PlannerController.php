<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\WorkBlock;
use Carbon\Carbon;

class PlannerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'tasks' => $request->user()->tasks()->with('subtasks')->latest('deadline')->get(),
            'events' => $request->user()->events()->orderBy('starts_at')->get(),
            'work_blocks' => $request->user()->workBlocks()->with('task', 'subtask')->orderBy('starts_at')->get(),
        ]);
    }

    public function storeTask(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'deadline' => ['required', 'date', 'after:now'],
            'priority' => ['required', 'in:low,medium,high'],
        ]);

        return response()->json($request->user()->tasks()->create($data), 201);
    }

    public function storeEvent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'all_day' => ['boolean'],
            'is_busy' => ['boolean'],
        ]);

        return response()->json($request->user()->events()->create($data + ['timezone' => 'Europe/Riga']), 201);
    }

    public function storeSubtask(Request $request, int $taskId): JsonResponse
    {
        $task = $request->user()->tasks()->findOrFail($taskId);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'expected_minutes' => ['required', 'integer', 'min:15', 'max:1440'],
            'sequence' => ['required', 'integer', 'min:1', 'max:50'],
        ]);
        $data['remaining_minutes'] = $data['expected_minutes'];
        return response()->json($task->subtasks()->create($data), 201);
    }

    public function updateTaskStatus(Request $request, int $taskId): JsonResponse
    {
        $task = $request->user()->tasks()->findOrFail($taskId);
        $data = $request->validate(['status' => ['required', 'in:not_started,in_progress,completed']]);
        $task->update($data);
        return response()->json($task->fresh('subtasks'));
    }

    public function updateSubtaskStatus(Request $request, int $subtaskId): JsonResponse
    {
        $subtask = $request->user()->tasks()->whereHas('subtasks', fn ($query) => $query->whereKey($subtaskId))->firstOrFail()->subtasks()->findOrFail($subtaskId);
        $data = $request->validate(['status' => ['required', 'in:not_started,in_progress,completed']]);
        $subtask->update([
            'status' => $data['status'],
            'remaining_minutes' => $data['status'] === 'completed' ? 0 : max($subtask->remaining_minutes, 1),
        ]);
        return response()->json($subtask->fresh());
    }

    public function previewPlan(Request $request): JsonResponse
    {
        $startDate = Carbon::parse($request->input('planning_start', now()->toDateString()), 'Europe/Riga')->startOfDay();
        $events = $request->user()->events()->where('is_busy', true)->get();
        $blocks = $request->user()->workBlocks()->where('ends_at', '>=', $startDate)->get();
        $items = $request->user()->tasks()->with('subtasks')->where('status', '!=', 'completed')->orderBy('deadline')->get();
        $preview = [];

        foreach ($items as $task) {
            foreach ($task->subtasks as $subtask) {
                if ($subtask->status === 'completed' || $subtask->remaining_minutes < 1) continue;
                $remaining = $subtask->remaining_minutes;
                $cursor = $startDate->copy();
                while ($remaining > 0 && $cursor->lessThan($task->deadline)) {
                    if ($cursor->isWeekday()) {
                        $slotStart = $cursor->copy()->setTime(16, 0);
                        $slotEnd = $cursor->copy()->setTime(20, 0);
                        while ($slotStart->lessThan($slotEnd) && $remaining > 0) {
                            $minutes = min(60, $remaining);
                            $candidateEnd = $slotStart->copy()->addMinutes($minutes);
                            $busy = $events->contains(fn ($event) => $slotStart->lt($event->ends_at) && $candidateEnd->gt($event->starts_at))
                                || $blocks->contains(fn ($block) => $slotStart->lt($block->ends_at) && $candidateEnd->gt($block->starts_at));
                            if (!$busy && $candidateEnd->lte($task->deadline)) {
                                $preview[] = ['task_id' => $task->id, 'subtask_id' => $subtask->id, 'task' => $task->title, 'subtask' => $subtask->title, 'starts_at' => $slotStart->toIso8601String(), 'ends_at' => $candidateEnd->toIso8601String(), 'minutes' => $minutes];
                                $remaining -= $minutes;
                            }
                            $slotStart = $candidateEnd;
                        }
                    }
                    $cursor->addDay()->startOfDay();
                }
            }
        }

        return response()->json(['preview' => $preview, 'unplanned_minutes' => $items->sum(fn ($task) => $task->subtasks->sum('remaining_minutes')) - collect($preview)->sum('minutes')]);
    }

    public function savePlan(Request $request): JsonResponse
    {
        $data = $request->validate([
            'preview' => ['required', 'array', 'min:1'],
            'preview.*.task_id' => ['required', 'integer'],
            'preview.*.subtask_id' => ['required', 'integer'],
            'preview.*.starts_at' => ['required', 'date'],
            'preview.*.ends_at' => ['required', 'date', 'after:preview.*.starts_at'],
            'preview.*.minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ]);

        $saved = collect($data['preview'])->map(function (array $item) use ($request) {
            $task = $request->user()->tasks()->findOrFail($item['task_id']);
            $subtask = $task->subtasks()->findOrFail($item['subtask_id']);
            return $request->user()->workBlocks()->create([
                'task_id' => $task->id,
                'subtask_id' => $subtask->id,
                'starts_at' => $item['starts_at'],
                'ends_at' => $item['ends_at'],
                'minutes' => $item['minutes'],
            ]);
        });

        return response()->json(['saved' => $saved->count()]);
    }
}
