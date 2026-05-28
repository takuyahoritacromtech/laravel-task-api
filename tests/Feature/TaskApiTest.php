<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function actingAsUser(): static
    {
        return $this->actingAs($this->user, 'sanctum');
    }

    // ---------- Auth ----------

    public function test_user_can_register(): void
    {
        $res = $this->postJson('/api/auth/register', [
            'name'                  => 'Test User',
            'email'                 => 'test@example.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $res->assertCreated()->assertJsonStructure(['user', 'token']);
    }

    public function test_user_can_login(): void
    {
        $res = $this->postJson('/api/auth/login', [
            'email'    => $this->user->email,
            'password' => 'password',
        ]);

        $res->assertOk()->assertJsonStructure(['token']);
    }

    // ---------- CRUD ----------

    public function test_user_can_create_a_task(): void
    {
        $res = $this->actingAsUser()->postJson('/api/tasks', [
            'title'    => 'Write unit tests',
            'priority' => 'high',
            'due_date' => now()->addDays(3)->toDateString(),
        ]);

        $res->assertCreated()
            ->assertJsonFragment(['title' => 'Write unit tests', 'priority' => 'high']);

        $this->assertDatabaseHas('tasks', ['title' => 'Write unit tests']);
    }

    public function test_user_can_list_own_tasks(): void
    {
        Task::factory()->count(3)->for($this->user)->create();

        $res = $this->actingAsUser()->getJson('/api/tasks');

        $res->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_user_cannot_see_other_users_tasks(): void
    {
        $other = User::factory()->create();
        $task  = Task::factory()->for($other)->create();

        $this->actingAsUser()
            ->getJson("/api/tasks/{$task->id}")
            ->assertForbidden();
    }

    public function test_user_can_update_task_status(): void
    {
        $task = Task::factory()->for($this->user)->create(['status' => 'pending']);

        $this->actingAsUser()
            ->patchJson("/api/tasks/{$task->id}", ['status' => 'completed'])
            ->assertOk()
            ->assertJsonFragment(['status' => 'completed']);
    }

    public function test_user_can_delete_a_task(): void
    {
        $task = Task::factory()->for($this->user)->create();

        $this->actingAsUser()
            ->deleteJson("/api/tasks/{$task->id}")
            ->assertOk();

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }

    public function test_tasks_can_be_filtered_by_status(): void
    {
        Task::factory()->for($this->user)->create(['status' => 'pending']);
        Task::factory()->for($this->user)->create(['status' => 'completed']);

        $res = $this->actingAsUser()->getJson('/api/tasks?status=pending');

        $res->assertOk()->assertJsonCount(1, 'data');
    }
}
