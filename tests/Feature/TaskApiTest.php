<?php

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;

it('creates a task', function () {
    $payload = [
        'title' => 'Buy groceries',
        'description' => 'Milk, eggs, bread',
        'due_date' => '2025-01-20T15:00:00',
        'priority' => 'high',
        'category' => 'Home',
        'status' => 'pending',
    ];

    $response = $this->postJson('/api/tasks', $payload);

    $response->assertCreated()
        ->assertJsonStructure(['id', 'message'])
        ->assertJson(['message' => 'Task created successfully']);

    $this->assertDatabaseHas('tasks', [
        'id' => $response->json('id'),
        'title' => 'Buy groceries',
        'priority' => TaskPriority::High->value,
        'status' => TaskStatus::Pending->value,
    ]);
});

it('defaults status and priority when not supplied', function () {
    $response = $this->postJson('/api/tasks', ['title' => 'Minimal task']);

    $response->assertCreated();

    $this->assertDatabaseHas('tasks', [
        'id' => $response->json('id'),
        'status' => TaskStatus::Pending->value,
        'priority' => TaskPriority::Medium->value,
    ]);
});

it('requires a title to create a task', function () {
    $response = $this->postJson('/api/tasks', ['description' => 'No title here']);

    $response->assertUnprocessable()->assertJsonValidationErrors('title');
});

it('rejects an invalid status or priority', function () {
    $response = $this->postJson('/api/tasks', [
        'title' => 'Bad enum values',
        'status' => 'not-a-real-status',
        'priority' => 'urgent',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors(['status', 'priority']);
});

it("accepts the assignment's Russian status and priority labels", function () {
    $response = $this->postJson('/api/tasks', [
        'title' => 'Задача1',
        'status' => 'не выполнена',
        'priority' => 'высокий',
    ]);

    $response->assertCreated();

    $this->assertDatabaseHas('tasks', [
        'id' => $response->json('id'),
        'status' => TaskStatus::Pending->value,
        'priority' => TaskPriority::High->value,
    ]);
});

it('normalizes Russian labels on update too', function () {
    $task = Task::factory()->create([
        'status' => TaskStatus::Pending,
        'priority' => TaskPriority::Low,
    ]);

    $response = $this->putJson("/api/tasks/{$task->id}", [
        'status' => 'выполнена',
        'priority' => 'средний',
    ]);

    $response->assertOk();

    $task->refresh();
    expect($task->status)->toBe(TaskStatus::Completed);
    expect($task->priority)->toBe(TaskPriority::Medium);
});

it('still rejects a Russian value that is not a recognized label', function () {
    $response = $this->postJson('/api/tasks', [
        'title' => 'Bad Russian label',
        'status' => 'какой-то мусор',
    ]);

    $response->assertUnprocessable()->assertJsonValidationErrors('status');
});

it('lists tasks with pagination metadata', function () {
    Task::factory()->count(20)->create();

    $response = $this->getJson('/api/tasks?per_page=5');

    $response->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('meta.per_page', 5)
        ->assertJsonPath('meta.total', 20);
});

it('searches tasks by title', function () {
    Task::factory()->create(['title' => 'Write report']);
    Task::factory()->create(['title' => 'Clean the kitchen']);

    $response = $this->getJson('/api/tasks?search=report');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Write report');
});

it('sorts tasks by due date', function () {
    $later = Task::factory()->create(['due_date' => now()->addDays(10)]);
    $sooner = Task::factory()->create(['due_date' => now()->addDay()]);

    $response = $this->getJson('/api/tasks?sort=due_date&order=asc');

    $response->assertOk()
        ->assertJsonPath('data.0.id', $sooner->id)
        ->assertJsonPath('data.1.id', $later->id);
});

it('rejects an invalid sort field', function () {
    $response = $this->getJson('/api/tasks?sort=not_a_column');

    $response->assertUnprocessable()->assertJsonValidationErrors('sort');
});

it('shows a single task', function () {
    $task = Task::factory()->create();

    $response = $this->getJson("/api/tasks/{$task->id}");

    $response->assertOk()->assertJsonPath('data.id', $task->id);
});

it('returns 404 for a missing task', function () {
    $response = $this->getJson('/api/tasks/999999');

    $response->assertNotFound();
});

it('updates only the supplied fields', function () {
    $task = Task::factory()->create([
        'title' => 'Original title',
        'priority' => TaskPriority::Low,
        'status' => TaskStatus::Pending,
    ]);

    $response = $this->putJson("/api/tasks/{$task->id}", [
        'status' => 'completed',
    ]);

    $response->assertOk()->assertJson(['message' => 'Task updated successfully']);

    $task->refresh();
    expect($task->status)->toBe(TaskStatus::Completed);
    expect($task->title)->toBe('Original title');
});

it('rejects clearing the title on update', function () {
    $task = Task::factory()->create();

    $response = $this->putJson("/api/tasks/{$task->id}", ['title' => '']);

    $response->assertUnprocessable()->assertJsonValidationErrors('title');
});

it('deletes a task', function () {
    $task = Task::factory()->create();

    $response = $this->deleteJson("/api/tasks/{$task->id}");

    $response->assertOk()->assertJson(['message' => 'Task deleted successfully']);
    $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
});
