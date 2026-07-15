<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class TaskController extends Controller
{
    #[OA\Get(
        path: '/api/tasks',
        summary: 'List tasks',
        description: 'Returns a paginated list of tasks. Supports searching by title and sorting by due date or creation date.',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', description: 'Search term matched against the task title', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sort', in: 'query', description: 'Field to sort by', schema: new OA\Schema(type: 'string', enum: ['due_date', 'created_at'], default: 'created_at')),
            new OA\Parameter(name: 'order', in: 'query', description: 'Sort direction', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'desc')),
            new OA\Parameter(name: 'per_page', in: 'query', description: 'Number of tasks per page (1-100)', schema: new OA\Schema(type: 'integer', default: 15)),
            new OA\Parameter(name: 'page', in: 'query', description: 'Page number', schema: new OA\Schema(type: 'integer', default: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Paginated list of tasks',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Task')),
                        new OA\Property(property: 'meta', type: 'object'),
                        new OA\Property(property: 'links', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Invalid query parameters', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'in:due_date,created_at'],
            'order' => ['nullable', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $sort = $validated['sort'] ?? 'created_at';
        $order = $validated['order'] ?? 'desc';
        $perPage = $validated['per_page'] ?? 15;

        $tasks = Task::query()
            ->when($validated['search'] ?? null, fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))
            ->orderBy($sort, $order)
            ->paginate($perPage)
            ->appends($request->query());

        return TaskResource::collection($tasks)->response();
    }

    #[OA\Post(
        path: '/api/tasks',
        summary: 'Create a task',
        tags: ['Tasks'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['title'],
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Buy groceries'),
                    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Milk, eggs, bread'),
                    new OA\Property(property: 'due_date', type: 'string', format: 'date-time', nullable: true, example: '2025-01-20T15:00:00'),
                    new OA\Property(property: 'status', type: 'string', description: 'Also accepts the assignment\'s Russian labels: "не выполнена" (pending), "выполнена" (completed).', enum: ['pending', 'completed'], example: 'pending'),
                    new OA\Property(property: 'priority', type: 'string', description: 'Also accepts the assignment\'s Russian labels: "низкий", "средний", "высокий".', enum: ['low', 'medium', 'high'], example: 'high'),
                    new OA\Property(property: 'category', type: 'string', nullable: true, example: 'Work'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Task created',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'id', type: 'integer', example: 1),
                    new OA\Property(property: 'message', type: 'string', example: 'Task created successfully'),
                ])
            ),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = Task::create($request->validated());

        return response()->json([
            'id' => $task->id,
            'message' => 'Task created successfully',
        ], 201);
    }

    #[OA\Get(
        path: '/api/tasks/{id}',
        summary: 'Get a task',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Task details', content: new OA\JsonContent(ref: '#/components/schemas/Task')),
            new OA\Response(response: 404, description: 'Task not found'),
        ]
    )]
    public function show(Task $task): TaskResource
    {
        return new TaskResource($task);
    }

    #[OA\Put(
        path: '/api/tasks/{id}',
        summary: 'Update a task',
        description: 'Updates any subset of a task\'s fields.',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Buy groceries and cook dinner'),
                    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Updated description'),
                    new OA\Property(property: 'due_date', type: 'string', format: 'date-time', nullable: true, example: '2025-01-25T18:00:00'),
                    new OA\Property(property: 'status', type: 'string', description: 'Also accepts the assignment\'s Russian labels: "не выполнена" (pending), "выполнена" (completed).', enum: ['pending', 'completed'], example: 'completed'),
                    new OA\Property(property: 'priority', type: 'string', description: 'Also accepts the assignment\'s Russian labels: "низкий", "средний", "высокий".', enum: ['low', 'medium', 'high'], example: 'low'),
                    new OA\Property(property: 'category', type: 'string', nullable: true, example: 'Home'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Task updated',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Task updated successfully'),
                ])
            ),
            new OA\Response(response: 404, description: 'Task not found'),
            new OA\Response(response: 422, description: 'Validation error', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $task->update($request->validated());

        return response()->json([
            'message' => 'Task updated successfully',
        ]);
    }

    #[OA\Delete(
        path: '/api/tasks/{id}',
        summary: 'Delete a task',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Task deleted',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'message', type: 'string', example: 'Task deleted successfully'),
                ])
            ),
            new OA\Response(response: 404, description: 'Task not found'),
        ]
    )]
    public function destroy(Task $task): JsonResponse
    {
        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully',
        ]);
    }
}
