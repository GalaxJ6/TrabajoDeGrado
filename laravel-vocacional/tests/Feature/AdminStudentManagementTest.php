<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VocationalAssessment;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStudentManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_only_administrators_can_open_student_management_pages(): void
    {
        $student = User::factory()->create();

        $this->get(route('admin.students.index'))->assertRedirect(route('login'));

        $this->actingAs($student)
            ->get(route('admin.students.index'))
            ->assertForbidden();

        $this->actingAs($student)
            ->get(route('admin.students.show', $student))
            ->assertForbidden();
    }

    public function test_admin_can_view_student_list_and_individual_assessment_details(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $student = User::factory()->create([
            'name' => 'Estudiante de prueba',
            'email' => 'estudiante@example.test',
            'gender' => 'mujer',
        ]);
        $assessment = VocationalAssessment::factory()->for($student)->create([
            'answers' => array_fill_keys(range(1, 24), 4),
            'riasec_scores' => ['R' => 80, 'I' => 70, 'A' => 60, 'S' => 50, 'E' => 40, 'C' => 30],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSeeText('Estudiante de prueba')
            ->assertSeeText('estudiante@example.test')
            ->assertDontSeeText($admin->email);

        $this->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertSeeText('Perfil Realista · Investigador · Artístico')
            ->assertDontSee('>'.$assessment->result_code.'<')
            ->assertSeeText('Carreras recomendadas para explorar')
            ->assertSeeText('Ingeniería ambiental')
            ->assertSeeText('71%')
            ->assertSeeText('Aplicar ciencia y tecnología al cuidado de ecosistemas y comunidades.')
            ->assertSeeText('Puntajes RIASEC')
            ->assertSeeText('80')
            ->assertSeeText('Respuestas individuales')
            ->assertSeeText('Me interesa armar o reparar objetos y dispositivos.')
            ->assertSeeText('4');
    }

    public function test_non_admin_cannot_open_an_admin_account_as_a_student_record(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $student = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.students.show', $admin))
            ->assertNotFound();

        $this->actingAs($student)
            ->get(route('admin.students.index'))
            ->assertForbidden();
    }

    public function test_admin_creation_command_prompts_for_and_hashes_password(): void
    {
        $this->artisan('admin:create-user', [
            'name' => 'Administradora',
            'email' => 'admin@example.test',
        ])
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'ClaveSegura2026!')
            ->expectsQuestion('Confirma la contraseña', 'ClaveSegura2026!')
            ->assertExitCode(0);

        $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();

        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('ClaveSegura2026!', $admin->password));
    }

    public function test_registration_cannot_assign_administrator_privileges(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Cuenta regular',
            'email' => 'regular@example.test',
            'gender' => 'mujer',
            'password' => 'Nebula2026!',
            'password_confirmation' => 'Nebula2026!',
            'is_admin' => true,
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'regular@example.test',
            'is_admin' => false,
        ]);
    }
}
