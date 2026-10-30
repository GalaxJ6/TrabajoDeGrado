<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VocationalAssessment;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NebulaFlowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_suite_uses_an_isolated_in_memory_database(): void
    {
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_public_pages_render_and_assessment_requires_authentication(): void
    {
        $this->get('/')->assertOk()->assertSeeText('Orientación STEM');
        $this->get('/login')->assertOk()->assertSeeText('Inicia sesión');
        $this->get('/registro')
            ->assertOk()
            ->assertSeeText('Crear cuenta')
            ->assertSeeText('Tipo de documento')
            ->assertSeeText('Número de documento')
            ->assertSeeText('Cédula de extranjería')
            ->assertSeeText('Mujer')
            ->assertSeeText('Hombre');

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('assessments.create'))->assertRedirect(route('login'));
        $this->get(route('research.index'))->assertRedirect(route('login'));
    }

    public function test_users_can_register_logout_and_sign_in(): void
    {
        $credentials = [
            'document_type' => 'cedula_ciudadania',
            'document_number' => '1020304050',
            'name' => 'Lucía Rojas',
            'email' => 'lucia@example.test',
            'gender' => 'mujer',
            'password' => 'Nebula2026!',
            'password_confirmation' => 'Nebula2026!',
        ];

        $this->post('/registro', $credentials)
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'id' => $credentials['document_number'],
            'document_type' => $credentials['document_type'],
            'email' => $credentials['email'],
            'gender' => 'mujer',
        ]);
        $this->assertAuthenticated();

        $this->post('/cerrar-sesion')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/login', [
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_student_can_submit_riasec_answers_and_view_explained_recommendations(): void
    {
        $student = User::factory()->create();
        $answers = array_fill_keys(range(1, 24), 2);
        foreach (range(1, 8) as $questionId) {
            $answers[$questionId] = 5;
        }

        $this->actingAs($student)
            ->get(route('assessments.create'))
            ->assertOk()
            ->assertSeeText('Me interesa');

        $this->post(route('assessments.store'), [
            'answers' => $answers,
            'academic' => [
                'mathematics' => 80,
                'natural_sciences' => 75,
            ],
            'career_interest' => 'ingenieria_sistemas',
        ])->assertRedirect();

        $assessment = VocationalAssessment::query()->firstOrFail();
        $this->assertSame($student->id, $assessment->user_id);
        $this->assertSame('RIA', $assessment->result_code);
        $this->assertSame('ingenieria_sistemas', $assessment->career_interest);
        $this->assertSame(100, $assessment->riasec_scores['R']);
        $this->assertSame(80, $assessment->academic_scores['mathematics']);

        $this->get(route('assessments.show', $assessment))
            ->assertOk()
            ->assertSeeText('Realista · Investigador · Artístico')
            ->assertDontSeeText('RIA Tu combinación principal')
            ->assertSeeText('Ingeniería de sistemas')
            ->assertSeeText('Te interesa explorar: Ingeniería de sistemas')
            ->assertSeeText('Coincidencia RIASEC');
    }

    public function test_registration_rejects_duplicate_email_and_unconfirmed_password(): void
    {
        User::factory()->create(['email' => 'lucia@example.test']);

        $this->from('/registro')->post('/registro', [
            'document_type' => 'cedula_ciudadania',
            'document_number' => User::query()->value('id'),
            'name' => 'Lucía Rojas',
            'email' => 'lucia@example.test',
            'gender' => 'mujer',
            'password' => 'Nebula2026!',
            'password_confirmation' => 'otra-clave',
        ])->assertRedirect('/registro')->assertSessionHasErrors(['document_number', 'email', 'password']);
    }

    public function test_registration_rejects_gender_values_outside_the_offered_options(): void
    {
        $this->from('/registro')->post('/registro', [
            'document_type' => 'cedula_ciudadania',
            'document_number' => '1020304051',
            'name' => 'Alex Rivera',
            'email' => 'alex@example.test',
            'gender' => 'otro',
            'password' => 'Nebula2026!',
            'password_confirmation' => 'Nebula2026!',
        ])->assertRedirect('/registro')->assertSessionHasErrors('gender');

        $this->assertDatabaseMissing('users', ['email' => 'alex@example.test']);
    }

    public function test_registration_rejects_invalid_document_type_and_number(): void
    {
        $this->from('/registro')->post('/registro', [
            'document_type' => 'pasaporte',
            'document_number' => 'ABC 123',
            'name' => 'Alex Rivera',
            'email' => 'alex@example.test',
            'gender' => 'hombre',
            'password' => 'Nebula2026!',
            'password_confirmation' => 'Nebula2026!',
        ])->assertRedirect('/registro')
            ->assertSessionHasErrors(['document_type', 'document_number']);

        $this->assertDatabaseMissing('users', ['email' => 'alex@example.test']);
    }

    public function test_registration_requires_an_identity_document(): void
    {
        $this->from('/registro')->post('/registro', [
            'name' => 'Alex Rivera',
            'email' => 'alex@example.test',
            'gender' => 'hombre',
            'password' => 'Nebula2026!',
            'password_confirmation' => 'Nebula2026!',
        ])->assertRedirect('/registro')
            ->assertSessionHasErrors(['document_type', 'document_number']);

        $this->assertDatabaseMissing('users', ['email' => 'alex@example.test']);
    }

    public function test_invalid_or_incomplete_answers_are_not_saved(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->from(route('assessments.create'))
            ->post(route('assessments.store'), [
                'answers' => [1 => 6],
                'academic' => ['mathematics' => 150],
            ])
            ->assertRedirect(route('assessments.create'))
            ->assertSessionHasErrors(['answers', 'answers.1', 'academic.mathematics']);

        $this->assertDatabaseCount('vocational_assessments', 0);
    }

    public function test_students_cannot_view_another_students_assessment(): void
    {
        $owner = User::factory()->create();
        $otherStudent = User::factory()->create();
        $assessment = VocationalAssessment::factory()->for($otherStudent)->create();

        $this->actingAs($owner)
            ->get(route('assessments.show', $assessment))
            ->assertNotFound();
    }

    public function test_research_dashboard_filters_aggregate_profiles_without_exposing_identity(): void
    {
        $women = User::factory()->count(5)->create(['gender' => 'mujer']);

        foreach ($women as $woman) {
            VocationalAssessment::factory()->for($woman)->create([
                'career_interest' => 'ingenieria_sistemas',
            ]);
        }

        $men = User::factory()->count(2)->create(['gender' => 'hombre']);
        foreach ($men as $man) {
            VocationalAssessment::factory()->for($man)->create([
                'career_interest' => 'ciencia_datos',
            ]);
        }

        $this->actingAs($women->first())
            ->get(route('research.index', ['gender' => 'mujer', 'career' => 'ingenieria_sistemas']))
            ->assertOk()
            ->assertSeeText('Personas inscritas en el sistema')
            ->assertSeeText('7')
            ->assertSeeText('5')
            ->assertSeeText('Ingeniería de sistemas')
            ->assertDontSeeText('lucia@example.test');
    }

    public function test_regular_users_can_see_anonymous_breakdowns_for_small_samples(): void
    {
        User::factory()->create();
        $student = User::factory()->create([
            'name' => 'Nombre Privado',
            'email' => 'privado@example.test',
            'gender' => 'mujer',
        ]);
        VocationalAssessment::factory()->for($student)->create([
            'answers' => array_fill_keys(range(1, 24), 5),
            'career_interest' => 'ingenieria_sistemas',
            'result_code' => 'RIA',
        ]);

        $this->actingAs(User::query()->where('email', '!=', $student->email)->firstOrFail())
            ->get(route('research.index', ['gender' => 'mujer', 'career' => 'ingenieria_sistemas']))
            ->assertOk()
            ->assertSeeText('Datos recopilados')
            ->assertSeeText('Ingeniería de sistemas')
            ->assertSeeText('Realista · Investigador · Artístico')
            ->assertDontSee('>RIA<')
            ->assertSeeText('Participantes por género')
            ->assertSeeText('1')
            ->assertDontSeeText('privado@example.test')
            ->assertDontSeeText('Nombre Privado')
            ->assertDontSeeText('Respuestas individuales')
            ->assertDontSeeText('Me interesa armar o reparar objetos y dispositivos.');
    }

    public function test_research_dashboard_explains_previously_calculated_model_metrics_in_plain_language(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ml/model_metrics.json', json_encode([
            'sample_size' => 100,
            'train_size' => 80,
            'test_size' => 20,
            'cross_validation_folds' => 5,
            'targets' => ['punt_global' => 'Global'],
            'models' => [
                'Random Forest' => [
                    'cross_validation' => ['nmae_percent_mean' => 12.34, 'nmae_percent_std' => 1.23],
                    'test' => [
                        'nmae_percent' => 12.34,
                        'r2_mean' => 0.678,
                        'mae_by_target' => ['Global' => 20.56],
                        'r2_by_target' => ['Global' => 0.7],
                        'mae_by_gender' => [
                            'F' => ['students' => 10, 'nmae_percent' => 11.11],
                            'M' => ['students' => 10, 'nmae_percent' => 13.33],
                        ],
                    ],
                ],
                'KNN' => [
                    'cross_validation' => ['nmae_percent_mean' => 15.67, 'nmae_percent_std' => 2.34],
                    'test' => [
                        'nmae_percent' => 15.67,
                        'r2_mean' => 0.456,
                        'mae_by_target' => ['Global' => 30.12],
                        'r2_by_target' => ['Global' => 0.5],
                        'mae_by_gender' => [
                            'F' => ['students' => 10, 'nmae_percent' => 14.44],
                            'M' => ['students' => 10, 'nmae_percent' => 16.66],
                        ],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR));

        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('research.index'))
            ->assertOk()
            ->assertSeeText('¿Qué tan cerca calculan los modelos?')
            ->assertSeeText('12.3% de la escala')
            ->assertSeeText('12.3% ± 1.2 puntos')
            ->assertSeeText('67.8%')
            ->assertSeeText('20.6 puntos')
            ->assertSeeText('10 en la prueba')
            ->assertSeeText('no es una probabilidad de acertar')
            ->assertSeeText('80 para aprender')
            ->assertSeeText('20 para comprobar');
    }

    public function test_icfes_command_summarizes_cr_only_csv_without_storing_rows(): void
    {
        Storage::fake('local');
        $path = tempnam(sys_get_temp_dir(), 'icfes-');
        file_put_contents($path, implode("\r", [
            'punt_c_naturales,punt_global,punt_ingles,punt_lectura_critica,punt_matematicas,punt_sociales_ciudadanas,estu_genero,cole_area_ubicacion',
            '70,300,55,60,80,65,F,URBANA',
            '50,240,45,50,60,55,M,RURAL',
        ])."\r");

        try {
            $this->artisan('icfes:analyze', ['path' => $path])->assertExitCode(0);

            $summary = json_decode(Storage::disk('local')->get('academic-benchmark.json'), true);
            $this->assertSame(2, $summary['records']);
            $this->assertSame(270, $summary['overall']['global']);
            $this->assertSame(50, $summary['overall']['english']);
            $this->assertSame(70, $summary['overall']['mathematics']);
            $this->assertSame(80, $summary['by_gender']['F']['mathematics']);
            $this->assertSame(50, $summary['by_area']['RURAL']['natural_sciences']);
            $this->assertSame(65, $summary['by_gender']['F']['social_studies']);
            $this->assertArrayNotHasKey('rows', $summary);
        } finally {
            unlink($path);
        }
    }
}
