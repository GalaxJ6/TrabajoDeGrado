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
            'questionnaire_version' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSeeText('Estudiante de prueba')
            ->assertSeeText($student->id)
            ->assertSeeText('estudiante@example.test')
            ->assertSeeText($admin->email)
            ->assertSeeText($admin->id);

        $this->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertSeeText('Perfil Realista · Investigador · Artístico')
            ->assertDontSee('>'.$assessment->result_code.'<')
            ->assertSeeText('Carreras recomendadas para explorar')
            ->assertSeeText('Ingeniería ambiental')
            ->assertSeeText('59%')
            ->assertSeeText('Desarrollar soluciones para el ambiente, el agua, los residuos y el saneamiento.')
            ->assertSeeText('Puntajes RIASEC')
            ->assertSeeText('80')
            ->assertSeeText('Respuestas individuales')
            ->assertSeeText('Me interesa armar o reparar objetos y dispositivos.')
            ->assertSeeText('4');
    }

    public function test_admin_can_filter_students_by_name_email_or_document(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $matchingStudent = User::factory()->create([
            'id' => '1098765432',
            'name' => 'María Gómez',
            'email' => 'maria.gomez@example.test',
        ]);
        $otherStudent = User::factory()->create([
            'id' => '1020304054',
            'name' => 'Carlos Pérez',
            'email' => 'carlos@example.test',
        ]);

        foreach (['María', 'maria.gomez@', '987654'] as $search) {
            $this->actingAs($admin)
                ->get(route('admin.students.index', ['search' => $search]))
                ->assertOk()
                ->assertSeeText($matchingStudent->name)
                ->assertDontSeeText($otherStudent->name)
                ->assertSee('value="'.$search.'"', false);
        }
    }

    public function test_student_search_shows_a_specific_empty_state(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('admin.students.index', ['search' => 'no-existe']))
            ->assertOk()
            ->assertSeeText('No se encontraron estudiantes con esa búsqueda.')
            ->assertSee('value="no-existe"', false);
    }

    public function test_admin_account_can_appear_in_student_list_and_assessment_details(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $student = User::factory()->create();
        VocationalAssessment::factory()->for($admin)->create([
            'answers' => array_fill_keys(range(1, 24), 4),
            'riasec_scores' => ['R' => 80, 'I' => 70, 'A' => 60, 'S' => 50, 'E' => 40, 'C' => 30],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSeeText($admin->email);

        $this->get(route('admin.students.show', $admin))
            ->assertOk()
            ->assertSeeText('Perfil Realista · Investigador · Artístico');

        $this->actingAs($student)
            ->get(route('admin.students.index'))
            ->assertForbidden();
    }

    public function test_admin_creation_command_prompts_for_and_hashes_password(): void
    {
        $this->artisan('admin:create-user', [
            'name' => 'Administradora',
            'email' => 'admin@example.test',
            'document_type' => 'cedula_ciudadania',
            'document_number' => '1020304052',
        ])
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'ClaveSegura2026!')
            ->expectsQuestion('Confirma la contraseña', 'ClaveSegura2026!')
            ->assertExitCode(0);

        $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();

        $this->assertTrue($admin->is_admin);
        $this->assertSame('1020304052', $admin->id);
        $this->assertSame('cedula_ciudadania', $admin->document_type);
        $this->assertTrue(Hash::check('ClaveSegura2026!', $admin->password));
    }

    public function test_registration_cannot_assign_administrator_privileges(): void
    {
        $this->post(route('register.store'), [
            'document_type' => 'tarjeta_identidad',
            'document_number' => '1020304053',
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
