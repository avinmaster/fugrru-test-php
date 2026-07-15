<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Task Manager API',
    description: 'REST API for managing a personal task list: create, list (with search, sort and pagination), view, update and delete tasks.'
)]
#[OA\Server(url: '/', description: 'Current server')]
#[OA\Tag(name: 'Tasks', description: 'CRUD operations on tasks')]
#[OA\Schema(
    schema: 'Task',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Buy groceries'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Milk, eggs, bread'),
        new OA\Property(property: 'due_date', type: 'string', format: 'date-time', nullable: true, example: '2025-01-20T15:00:00+00:00'),
        new OA\Property(property: 'status', type: 'string', enum: ['pending', 'completed'], example: 'pending'),
        new OA\Property(property: 'priority', type: 'string', enum: ['low', 'medium', 'high'], example: 'high'),
        new OA\Property(property: 'category', type: 'string', nullable: true, example: 'Work'),
        new OA\Property(property: 'create_date', type: 'string', format: 'date-time', example: '2025-01-20T15:00:00+00:00'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2025-01-20T15:00:00+00:00'),
    ]
)]
#[OA\Schema(
    schema: 'ValidationError',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The title field is required.'),
        new OA\Property(
            property: 'errors',
            type: 'object',
            example: ['title' => ['The title field is required.']]
        ),
    ]
)]
abstract class Controller
{
    //
}
