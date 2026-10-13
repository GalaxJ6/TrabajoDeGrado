<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class NebulaFlowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_suite_uses_an_isolated_in_memory_database(): void
    {
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_public_pages_render_and_tasks_require_authentication(): void
    {
        $this->get('/')->assertOk()->assertSeeText('Nébula');
        $this->get('/login')->assertOk()->assertSeeText('Inicia sesión');
        $this->get('/registro')->assertOk()->assertSeeText('Crear cuenta');

        $this->get(route('tasks.index'))->assertRedirect(route('login'));
    }

    public function test_users_can_register_logout_and_sign_in(): void
    {
        $credentials = [
            'name' => 'Lucía Rojas',
            'email' => 'lucia@example.test',
            'password' => 'Nebula2026!',
            'password_confirmation' => 'Nebula2026!',
        ];

        $this->post('/registro', $credentials)
            ->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('users', ['email' => $credentials['email']]);
        $this->assertAuthenticated();

        $this->post('/cerrar-sesion')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/login', [
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ])->assertRedirect(route('tasks.index'));

        $this->assertAuthenticated();
    }

    public function test_users_can_manage_only_their_own_tasks(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $privateTask = Task::factory()->for($otherUser)->create(['title' => 'Tarea privada']);
        $pastTask = Task::factory()->for($owner)->create([
            'title' => 'Entrega atrasada',
            'due_date' => now()->subDay()->toDateString(),
        ]);
        $dueDate = now()->addDays(10)->toDateString();

        $this->actingAs($owner)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertDontSeeText('Tarea privada');

        $this->post(route('tasks.store'), [
            'title' => 'Preparar presentación',
            'description' => 'Revisar las láminas',
            'due_date' => $dueDate,
        ])->assertRedirect(route('tasks.index'));

        $task = $owner->tasks()->where('title', 'Preparar presentación')->firstOrFail();

        $this->patch(route('tasks.update', $task), [
            'title' => 'Presentación final',
            'description' => 'Lista para entregar',
            'due_date' => now()->addDays(11)->toDateString(),
            'completed' => true,
        ])->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Presentación final',
            'completed' => true,
        ]);

        $this->patch(route('tasks.update', $privateTask), [
            'title' => 'Acceso indebido',
            'description' => '',
            'due_date' => '',
        ])->assertNotFound();

        $this->patch(route('tasks.update', $pastTask), [
            'title' => 'Entrega terminada',
            'description' => '',
            'due_date' => $pastTask->due_date->toDateString(),
            'completed' => true,
        ])->assertRedirect(route('tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $pastTask->id,
            'title' => 'Entrega terminada',
            'completed' => true,
        ]);

        $this->delete(route('tasks.destroy', $task))->assertRedirect(route('tasks.index'));
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    public function test_registration_rejects_duplicate_email_and_unconfirmed_password(): void
    {
        User::factory()->create(['email' => 'lucia@example.test']);

        $this->from('/registro')->post('/registro', [
            'name' => 'Lucía Rojas',
            'email' => 'lucia@example.test',
            'password' => 'Nebula2026!',
            'password_confirmation' => 'otra-clave',
        ])->assertRedirect('/registro')->assertSessionHasErrors(['email', 'password']);
    }
}
