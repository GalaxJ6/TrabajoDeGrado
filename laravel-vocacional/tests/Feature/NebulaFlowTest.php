<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VocationalAssessment;
use App\Services\AcademicScorePredictionService;
use App\Services\VocationalRecommendationService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NebulaFlowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_stem_assessment_covers_all_requested_career_groups(): void
    {
        $recommendations = app(VocationalRecommendationService::class);

        $this->assertSame(81, $recommendations->questionCount());
        $this->assertSame(8, count($recommendations->questionGroups()['R']['questions']));
        $this->assertSame(8, count($recommendations->questionGroups()['C']['questions']));
        $this->assertCount(20, $recommendations->careerChoices());
        $this->assertSame([
            'Biología, microbiología y afines',
            'Física',
            'Geología y otros programas de ciencias naturales',
            'Ingeniería administrativa y afines',
            'Ingeniería agrícola, forestal y afines',
            'Ingeniería agroindustrial, alimentos y afines',
            'Ingeniería agronómica, pecuaria y afines',
            'Ingeniería ambiental, sanitaria y afines',
            'Ingeniería biomédica y afines',
            'Ingeniería civil y afines',
            'Ingeniería de minas, metalurgia y afines',
            'Ingeniería de sistemas, telemática y afines',
            'Ingeniería eléctrica y afines',
            'Ingeniería electrónica, telecomunicaciones y afines',
            'Ingeniería industrial y afines',
            'Ingeniería mecánica y afines',
            'Ingeniería química y afines',
            'Matemáticas, estadística y afines',
            'Otras ingenierías',
            'Química y afines',
        ], array_values($recommendations->careerChoices()));
    }

    public function test_legacy_assessments_keep_their_original_question_labels_and_stem_answers(): void
    {
        $recommendations = app(VocationalRecommendationService::class);
        $legacyAnswers = array_fill_keys(range(1, 57), 3);

        $labels = $recommendations->questionLabelsForVersion(null);

        $this->assertSame('Me interesa armar o reparar objetos y dispositivos.', $labels[1]);
        $this->assertSame('Me interesa observar organismos y comprender cómo viven e interactúan.', $labels[25]);
        $this->assertTrue($recommendations->hasStemInterestAnswers($legacyAnswers));
        $this->assertSame(50, $recommendations->stemInterestScores($legacyAnswers)['computing_data']);
    }

    public function test_academic_predictions_contribute_twenty_percent_to_career_affinity(): void
    {
        $recommendations = app(VocationalRecommendationService::class);
        $scores = array_fill_keys(['R', 'I', 'A', 'S', 'E', 'C'], 50);
        $answers = array_fill_keys(range(1, 81), 3);

        $career = $recommendations->recommendations(
            $scores,
            $answers,
            ['mathematics' => 100, 'natural_sciences' => 100],
        )[0];

        $this->assertSame(50, $career['riasec_fit']);
        $this->assertSame(50, $career['stem_fit']);
        $this->assertSame(100, $career['academic_fit']);
        $this->assertSame(60, $career['fit']);
    }

    public function test_suite_uses_an_isolated_in_memory_database(): void
    {
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_prediction_service_fails_when_shared_token_is_missing(): void
    {
        config(['services.vocational_ml.token' => '']);
        Http::preventStrayRequests();

        $this->expectException(\RuntimeException::class);

        app(AcademicScorePredictionService::class)->predict([], []);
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
        config(['services.vocational_ml.token' => 'test-token']);
        $answers = array_fill_keys(range(1, 81), 3);
        foreach (range(1, 8) as $questionId) {
            $answers[$questionId] = 5;
        }
        foreach (range(73, 75) as $questionId) {
            $answers[$questionId] = 5;
        }

        $predictionUrl = rtrim((string) config('services.vocational_ml.url'), '/').'/predict';
        Http::preventStrayRequests();
        Http::fake([
            $predictionUrl => Http::response([
                'model' => 'Random Forest',
                'scores' => [
                    'natural_sciences' => 74.5,
                    'global' => 300.0,
                    'english' => 65.0,
                    'critical_reading' => 68.0,
                    'mathematics' => 79.0,
                    'social_studies' => 67.0,
                ],
                'riasec_classification' => [
                    'model' => 'Random Forest',
                    'label' => 'STEM',
                    'stem_probability' => 0.82,
                    'is_proxy' => true,
                ],
            ]),
        ]);

        $this->actingAs($student)
            ->get(route('assessments.create'))
            ->assertOk()
            ->assertSeeText('Intereses en áreas STEM')
            ->assertSeeText('Contexto para la estimación académica')
            ->assertSeeText('Biología, microbiología y afines')
            ->assertSee('name="academic_context[cole_depto_ubicacion]"', false)
            ->assertSee('name="academic_context[cole_mcpio_ubicacion]"', false)
            ->assertSee('name="academic_context[estu_depto_reside]"', false)
            ->assertSee('value="COLOMBIA" selected', false)
            ->assertSee('"BOGOTA":{"BOGOTA":', false);

        $this->post(route('assessments.store'), [
            'answers' => $answers,
            'academic_context' => [
                'periodo' => 20252,
                'cole_area_ubicacion' => 'URBANA',
                'cole_bilingue' => 'N',
                'cole_depto_ubicacion' => 'BOGOTA',
                'cole_genero' => 'MIXTO',
                'cole_mcpio_ubicacion' => 'Bogotá',
                'cole_sede_principal' => 'S',
                'estu_depto_reside' => 'Bogotá',
                'estu_nacionalidad' => 'Colombia',
            ],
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
        $this->assertSame('openpsych-riasec-48-v1', $assessment->questionnaire_version);
        $this->assertSame(100, $assessment->riasec_scores['R']);
        $this->assertSame(80, $assessment->academic_scores['mathematics']);
        $this->assertSame(79, $assessment->academic_predictions['mathematics']);
        $this->assertSame('STEM', $assessment->riasec_prediction['label']);
        $this->assertSame(0.82, $assessment->riasec_prediction['stem_probability']);
        $this->assertSame('BOGOTA', $assessment->academic_context['cole_depto_ubicacion']);
        $this->assertSame(100, app(VocationalRecommendationService::class)
            ->stemInterestScores($assessment->answers)['computing_data']);
        $this->assertSame(
            'Ingeniería de sistemas, telemática y afines',
            app(VocationalRecommendationService::class)
                ->recommendations(
                    $assessment->riasec_scores,
                    $assessment->answers,
                    array_merge($assessment->academic_predictions, $assessment->academic_scores),
                )[0]['title'],
        );
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === $predictionUrl
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request->data()['cole_depto_ubicacion'] === 'BOGOTA'
            && count($request->data()['riasec_answers']) === 48
            && $request->data()['riasec_answers'][0] === 5
            && ! array_key_exists('riasec_scores', $request->data())
            && ! array_key_exists('estu_genero', $request->data()));

        $this->get(route('assessments.show', $assessment))
            ->assertOk()
            ->assertSeeText('Realista · Investigador · Artístico')
            ->assertDontSeeText('RIA Tu combinación principal')
            ->assertSeeText('Ingeniería de sistemas')
            ->assertSeeText('Te interesa explorar: Ingeniería de sistemas')
            ->assertSeeText('Computación y datos')
            ->assertSeeText('Puntajes Saber 11 estimados')
            ->assertSeeText('Afinidad STEM estimada')
            ->assertSeeText('etiquetas proxy')
            ->assertSeeText('36 %')
            ->assertSeeText('Preferencias STEM')
            ->assertSeeText('no son la salida de un único modelo predictivo')
            ->assertSeeText('ni cambia el orden de las carreras recomendadas')
            ->assertSeeText('REGRESIÓN EXPERIMENTAL · RANDOM FOREST')
            ->assertSeeText('no se entrenaron como un sistema conjunto')
            ->assertSeeText('Afinidad orientativa');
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
            ->assertSessionHasErrors(['answers', 'answers.1', 'academic.mathematics', 'academic_context.periodo']);

        $this->assertDatabaseCount('vocational_assessments', 0);
    }

    public function test_assessment_rejects_geography_outside_colombia_and_mismatched_municipality(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->from(route('assessments.create'))
            ->post(route('assessments.store'), [
                'answers' => array_fill_keys(range(1, 81), 3),
                'academic_context' => [
                    'periodo' => 20252,
                    'cole_area_ubicacion' => 'URBANA',
                    'cole_bilingue' => 'N',
                    'cole_depto_ubicacion' => 'ANTIOQUIA',
                    'cole_genero' => 'MIXTO',
                    'cole_mcpio_ubicacion' => 'BOGOTA',
                    'cole_sede_principal' => 'S',
                    'estu_depto_reside' => 'OTRO PAIS',
                    'estu_nacionalidad' => 'VENEZUELA',
                ],
                'career_interest' => 'ingenieria_sistemas',
            ])
            ->assertRedirect(route('assessments.create'))
            ->assertSessionHasErrors([
                'academic_context.cole_mcpio_ubicacion',
                'academic_context.estu_depto_reside',
                'academic_context.estu_nacionalidad',
            ]);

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

    public function test_research_dashboard_shows_aggregate_gender_stem_gap(): void
    {
        $women = collect([
            '1019456827',
            '1023457198',
            '1038674215',
        ])->map(fn (string $document): User => User::factory()->create([
            'id' => $document,
            'gender' => 'mujer',
        ]));
        $womenPredictions = [
            ['label' => 'STEM', 'stem_probability' => 0.72, 'is_proxy' => true],
            ['label' => 'STEM', 'stem_probability' => 0.68, 'is_proxy' => true],
            ['label' => 'NO STEM', 'stem_probability' => 0.42, 'is_proxy' => true],
        ];

        foreach ($women as $index => $woman) {
            VocationalAssessment::factory()->for($woman)->create([
                'career_interest' => 'ingenieria_sistemas',
                'riasec_prediction' => $womenPredictions[$index],
            ]);
        }

        $men = collect([
            '1042981653',
            '1057163924',
        ])->map(fn (string $document): User => User::factory()->create([
            'id' => $document,
            'gender' => 'hombre',
        ]));
        $menPredictions = [
            ['label' => 'STEM', 'stem_probability' => 0.75, 'is_proxy' => true],
            ['label' => 'NO STEM', 'stem_probability' => 0.45, 'is_proxy' => true],
        ];

        foreach ($men as $index => $man) {
            VocationalAssessment::factory()->for($man)->create([
                'career_interest' => 'ingenieria_sistemas',
                'riasec_prediction' => $menPredictions[$index],
            ]);
        }

        $this->actingAs($women->first())
            ->get(route('research.index'))
            ->assertOk()
            ->assertSeeText('Afinidad STEM por género')
            ->assertSeeText('66.7%')
            ->assertSeeText('50.0%')
            ->assertSeeText('16.7 puntos porcentuales')
            ->assertSeeText('Distribución de afinidad STEM')
            ->assertSeeText('Sí afines con STEM')
            ->assertSeeText('No afines con STEM')
            ->assertSeeText('Los porcentajes se calculan dentro de cada grupo')
            ->assertSeeText('Esta muestra es simulada')
            ->assertDontSeeText($women->first()->email)
            ->assertDontSeeText($men->first()->email);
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

    public function test_research_dashboard_displays_proxy_classifier_metrics_and_confusion_matrix(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ml/riasec_classifier_metrics.json', json_encode([
            'sample_size' => 12000,
            'available_labeled_rows' => 65188,
            'selected_model' => 'Random Forest',
            'models' => [
                'Random Forest' => [
                    'cross_validation' => ['f1_macro_mean' => 0.6264],
                    'test' => [
                        'accuracy' => 0.7037,
                        'majority_baseline_accuracy' => 0.7158,
                        'precision_stem' => 0.4748,
                        'recall_stem' => 0.4003,
                        'f1_stem' => 0.4344,
                        'confusion_matrix' => [[1416, 302], [409, 273]],
                        'confusion_matrix_labels' => ['No STEM', 'STEM'],
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR));

        $this->actingAs(User::factory()->create())
            ->get(route('research.index'))
            ->assertOk()
            ->assertSeeText('Afinidad STEM proxy')
            ->assertSeeText('70.4%')
            ->assertSeeText('71.6%')
            ->assertSeeText('43.4%')
            ->assertSeeText('Matriz de confusión')
            ->assertSeeText('65,188 respuestas etiquetables');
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
