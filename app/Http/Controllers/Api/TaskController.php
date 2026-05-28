<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaskController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Task::class, 'task');
    }

    /**
     * List the authenticated user's tasks with optional filtering.
     *
     * Query params:
     *   status   = pending | in_progress | completed
     *   priority = low | medium | high
     *   sort     = due_date | priority | created_at (default: created_at)
     *   order    = asc | desc (default: desc)
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $tasks = $request->user()
            ->tasks()
            ->when($request->status,   fn ($q, $v) => $q->where('status', $v))
            ->when($request->priority, fn ($q, $v) => $q->where('priority', $v))
            ->orderBy(
                in_array($request->sort, ['due_date', 'priority', 'created_at'])
                    ? $request->sort
                    : 'created_at',
                $request->order === 'asc' ? 'asc' : 'desc'
            )
            ->paginate(15);

        return TaskResource::collection($tasks);
    }

    /**
     * Create a new task for the authenticated user.
     */
    public function store(StoreTaskRequest $request): TaskResource
    {
        $task = $request->user()->tasks()->create($request->validated());

        return new TaskResource($task);
    }

    /**
     * Show a single task.
     */
    public function show(Task $task): TaskResource
    {
        return new TaskResource($task);
    }

    /**
     * Update an existing task.
     */
    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $task->update($request->validated());

        return new TaskResource($task->fresh());
    }

    /**
     * Delete a task.
     */
    public function destroy(Task $task): JsonResponse
    {
        $task->delete();

        return response()->json(['message' => 'Task deleted.'], 200);
    }

    /**
     * Mark multiple tasks as completed in one request.
     */
    public function bulkComplete(Request $request): JsonResponse
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);

        $count = $request->user()
            ->tasks()
            ->whereIn('id', $request->ids)
            ->update(['status' => Task::STATUS_COMPLETED]);

        return response()->json(['message' => "{$count} task(s) marked as completed."]);
    }

    /**
     * Delete multiple tasks in one request.
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);

        $count = $request->user()
            ->tasks()
            ->whereIn('id', $request->ids)
            ->delete();

        return response()->json(['message' => "{$count} task(s) deleted."]);
    }
}
