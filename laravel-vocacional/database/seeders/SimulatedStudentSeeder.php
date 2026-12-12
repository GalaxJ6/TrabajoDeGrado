<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\VocationalAssessment;
use App\Services\VocationalRecommendationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SimulatedStudentSeeder extends Seeder
{
    /**
     * Inserta una muestra simulada de 32 estudiantes colombianos.
     */
    public function run(): void
    {
        $recommendations = app(VocationalRecommendationService::class);
        $students = $this->students();
        $credentials = [];

        DB::transaction(function (): void {
            User::query()
                ->whereBetween('id', ['1000000001', '1000000032'])
                ->delete();
        });

        DB::transaction(function () use ($recommendations, $students, &$credentials): void {
            foreach ($students as $index => $student) {
                $password = Str::random(12);
                $user = User::query()->firstOrCreate(
                    ['id' => $student['document_number']],
                    [
                        'document_type' => 'tarjeta_identidad',
                        'name' => $student['name'],
                        'email' => $student['email'],
                        'password' => $password,
                        'gender' => $student['gender'],
                        'email_verified_at' => now()->subDays(($index % 12) + 1),
                        'is_admin' => false,
                    ],
                );

                $answers = $this->answers($student['scores'], $index);
                $scores = $recommendations->score($answers);
                $profile = $recommendations->profile($scores);

                VocationalAssessment::query()->updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'answers' => $answers,
                        'riasec_scores' => $scores,
                        'academic_scores' => $student['academic_scores'],
                        'academic_context' => $student['academic_context'],
                        'academic_predictions' => $student['academic_predictions'],
                        'riasec_prediction' => [
                            'model' => 'simulated-random-forest-v1',
                            'label' => $student['stem_label'],
                            'stem_probability' => $student['stem_probability'],
                            'is_proxy' => true,
                        ],
                        'questionnaire_version' => VocationalRecommendationService::QUESTIONNAIRE_VERSION,
                        'result_code' => $profile['code'],
                        'career_interest' => $student['career_interest'],
                        'completed_at' => now()->subDays((($index * 3) % 90) + 1),
                    ],
                );

                if ($user->wasRecentlyCreated) {
                    $credentials[] = [
                        'documento' => $student['document_number'],
                        'correo' => $student['email'],
                        'contraseña' => $password,
                    ];
                }
            }
        });

        $this->command?->info('Se cargaron 32 perfiles simulados: 18 mujeres y 14 hombres.');

        if ($credentials !== []) {
            $this->command?->table(['Documento', 'Correo', 'Contraseña'], $credentials);
        } else {
            $this->command?->warn('Los estudiantes ya existían; no se modificaron sus contraseñas.');
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function students(): array
    {
        return [
            ['document_number' => '1019456827', 'name' => 'Valentina Rojas', 'email' => 'v-rojas@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 38, 'I' => 81, 'A' => 63, 'S' => 75, 'E' => 44, 'C' => 56], 'academic_scores' => ['mathematics' => 72, 'natural_sciences' => 78], 'academic_context' => $this->academicContext('BOGOTA D.C.', 'BOGOTA D.C.', 'N'), 'academic_predictions' => ['mathematics' => 71.2, 'natural_sciences' => 76.8], 'stem_label' => 'STEM', 'stem_probability' => 0.74, 'career_interest' => 'biologia_microbiologia'],
            ['document_number' => '1023457198', 'name' => 'Samuel Rodríguez', 'email' => 's-rodriguez@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 66, 'I' => 84, 'A' => 34, 'S' => 47, 'E' => 53, 'C' => 72], 'academic_scores' => ['mathematics' => 86, 'natural_sciences' => 82], 'academic_context' => $this->academicContext('ANTIOQUIA', 'ANTIOQUIA', 'S'), 'academic_predictions' => ['mathematics' => 84.1, 'natural_sciences' => 80.5], 'stem_label' => 'STEM', 'stem_probability' => 0.89, 'career_interest' => 'ingenieria_mecanica'],
            ['document_number' => '1038674215', 'name' => 'Salomé Martínez', 'email' => 's-martinez@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 28, 'I' => 69, 'A' => 88, 'S' => 72, 'E' => 47, 'C' => 41], 'academic_scores' => ['mathematics' => 64, 'natural_sciences' => 70], 'academic_context' => $this->academicContext('VALLE DEL CAUCA', 'VALLE DEL CAUCA', 'N'), 'academic_predictions' => ['mathematics' => 66.3, 'natural_sciences' => 69.2], 'stem_label' => 'STEM', 'stem_probability' => 0.62, 'career_interest' => 'ingenieria_biomedica'],
            ['document_number' => '1042981653', 'name' => 'Mateo García', 'email' => 'm-garcia@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 72, 'I' => 78, 'A' => 31, 'S' => 41, 'E' => 59, 'C' => 68], 'academic_scores' => ['mathematics' => 88, 'natural_sciences' => 85], 'academic_context' => $this->academicContext('CUNDINAMARCA', 'CUNDINAMARCA', 'S'), 'academic_predictions' => ['mathematics' => 86.7, 'natural_sciences' => 83.4], 'stem_label' => 'STEM', 'stem_probability' => 0.92, 'career_interest' => 'ingenieria_sistemas'],
            ['document_number' => '1057163924', 'name' => 'Isabella Torres', 'email' => 'i-torres@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 34, 'I' => 64, 'A' => 79, 'S' => 84, 'E' => 62, 'C' => 45], 'academic_scores' => ['mathematics' => 67, 'natural_sciences' => 73], 'academic_context' => $this->academicContext('ATLANTICO', 'ATLANTICO', 'N'), 'academic_predictions' => ['mathematics' => 68.1, 'natural_sciences' => 72.4], 'stem_label' => 'STEM', 'stem_probability' => 0.63, 'career_interest' => 'ingenieria_ambiental_sanitaria'],
            ['document_number' => '1064328571', 'name' => 'Juan Sebastián Castillo', 'email' => 'j-castillo@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 48, 'I' => 73, 'A' => 39, 'S' => 58, 'E' => 86, 'C' => 77], 'academic_scores' => ['mathematics' => 76, 'natural_sciences' => 68], 'academic_context' => $this->academicContext('SANTANDER', 'SANTANDER', 'S'), 'academic_predictions' => ['mathematics' => 74.8, 'natural_sciences' => 69.6], 'stem_label' => 'NO STEM', 'stem_probability' => 0.47, 'career_interest' => 'ingenieria_administrativa'],
            ['document_number' => '1078942516', 'name' => 'Mariana Gómez', 'email' => 'm-gomez@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 44, 'I' => 86, 'A' => 52, 'S' => 69, 'E' => 47, 'C' => 61], 'academic_scores' => ['mathematics' => 81, 'natural_sciences' => 89], 'academic_context' => $this->academicContext('BOGOTA D.C.', 'BOGOTA D.C.', 'N'), 'academic_predictions' => ['mathematics' => 79.6, 'natural_sciences' => 87.3], 'stem_label' => 'STEM', 'stem_probability' => 0.83, 'career_interest' => 'quimica'],
            ['document_number' => '1085730249', 'name' => 'Andrés Peña', 'email' => 'a-pena@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 81, 'I' => 63, 'A' => 36, 'S' => 42, 'E' => 71, 'C' => 64], 'academic_scores' => ['mathematics' => 79, 'natural_sciences' => 76], 'academic_context' => $this->academicContext('NORTE DE SANTANDER', 'NORTE DE SANTANDER', 'S'), 'academic_predictions' => ['mathematics' => 77.9, 'natural_sciences' => 74.2], 'stem_label' => 'STEM', 'stem_probability' => 0.79, 'career_interest' => 'ingenieria_civil'],
            ['document_number' => '1092386741', 'name' => 'Camila Vargas', 'email' => 'c-vargas@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 32, 'I' => 71, 'A' => 83, 'S' => 78, 'E' => 58, 'C' => 49], 'academic_scores' => ['mathematics' => 69, 'natural_sciences' => 74], 'academic_context' => $this->academicContext('BOYACA', 'BOYACA', 'N'), 'academic_predictions' => ['mathematics' => 70.4, 'natural_sciences' => 73.1], 'stem_label' => 'NO STEM', 'stem_probability' => 0.42, 'career_interest' => 'ingenieria_ambiental_sanitaria'],
            ['document_number' => '1104857326', 'name' => 'Sebastián Duarte', 'email' => 's-duarte@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 69, 'I' => 88, 'A' => 42, 'S' => 51, 'E' => 64, 'C' => 73], 'academic_scores' => ['mathematics' => 90, 'natural_sciences' => 87], 'academic_context' => $this->academicContext('RISARALDA', 'RISARALDA', 'S'), 'academic_predictions' => ['mathematics' => 88.8, 'natural_sciences' => 85.7], 'stem_label' => 'STEM', 'stem_probability' => 0.94, 'career_interest' => 'matematicas_estadistica'],
            ['document_number' => '1116728493', 'name' => 'Luciana Herrera', 'email' => 'l-herrera@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 41, 'I' => 76, 'A' => 62, 'S' => 89, 'E' => 53, 'C' => 58], 'academic_scores' => ['mathematics' => 70, 'natural_sciences' => 77], 'academic_context' => $this->academicContext('CALDAS', 'CALDAS', 'N'), 'academic_predictions' => ['mathematics' => 71.3, 'natural_sciences' => 75.9], 'stem_label' => 'STEM', 'stem_probability' => 0.65, 'career_interest' => 'ingenieria_biomedica'],
            ['document_number' => '1123985417', 'name' => 'Miguel Ángel Ruiz', 'email' => 'm-ruiz@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 83, 'I' => 72, 'A' => 38, 'S' => 44, 'E' => 57, 'C' => 69], 'academic_scores' => ['mathematics' => 84, 'natural_sciences' => 81], 'academic_context' => $this->academicContext('HUILA', 'HUILA', 'S'), 'academic_predictions' => ['mathematics' => 82.6, 'natural_sciences' => 79.8], 'stem_label' => 'STEM', 'stem_probability' => 0.87, 'career_interest' => 'ingenieria_minas_metalurgia'],
            ['document_number' => '1137459268', 'name' => 'Sofía Ramírez', 'email' => 's-ramirez@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 37, 'I' => 82, 'A' => 71, 'S' => 65, 'E' => 49, 'C' => 54], 'academic_scores' => ['mathematics' => 74, 'natural_sciences' => 84], 'academic_context' => $this->academicContext('TOLIMA', 'TOLIMA', 'N'), 'academic_predictions' => ['mathematics' => 73.5, 'natural_sciences' => 82.1], 'stem_label' => 'STEM', 'stem_probability' => 0.76, 'career_interest' => 'biologia_microbiologia'],
            ['document_number' => '1142865739', 'name' => 'Santiago Acosta', 'email' => 's-acosta@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 61, 'I' => 77, 'A' => 45, 'S' => 55, 'E' => 84, 'C' => 66], 'academic_scores' => ['mathematics' => 83, 'natural_sciences' => 75], 'academic_context' => $this->academicContext('QUINDIO', 'QUINDIO', 'S'), 'academic_predictions' => ['mathematics' => 81.4, 'natural_sciences' => 76.3], 'stem_label' => 'STEM', 'stem_probability' => 0.81, 'career_interest' => 'ingenieria_industrial'],
            ['document_number' => '1156392847', 'name' => 'Ana Sofía Castro', 'email' => 'a-castro@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 29, 'I' => 68, 'A' => 91, 'S' => 74, 'E' => 55, 'C' => 43], 'academic_scores' => ['mathematics' => 62, 'natural_sciences' => 68], 'academic_context' => $this->academicContext('CAUCA', 'CAUCA', 'N'), 'academic_predictions' => ['mathematics' => 64.2, 'natural_sciences' => 67.5], 'stem_label' => 'NO STEM', 'stem_probability' => 0.29, 'career_interest' => 'ingenieria_biomedica'],
            ['document_number' => '1168247531', 'name' => 'Nicolás Mendoza', 'email' => 'n-mendoza@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 74, 'I' => 85, 'A' => 33, 'S' => 46, 'E' => 62, 'C' => 71], 'academic_scores' => ['mathematics' => 89, 'natural_sciences' => 86], 'academic_context' => $this->academicContext('BOLIVAR', 'BOLIVAR', 'S'), 'academic_predictions' => ['mathematics' => 87.1, 'natural_sciences' => 84.9], 'stem_label' => 'STEM', 'stem_probability' => 0.91, 'career_interest' => 'ingenieria_electronica_telecomunicaciones'],
            ['document_number' => '1174936825', 'name' => 'Daniela Muñoz', 'email' => 'd-munoz@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 35, 'I' => 79, 'A' => 68, 'S' => 82, 'E' => 51, 'C' => 57], 'academic_scores' => ['mathematics' => 73, 'natural_sciences' => 80], 'academic_context' => $this->academicContext('META', 'META', 'N'), 'academic_predictions' => ['mathematics' => 72.7, 'natural_sciences' => 78.8], 'stem_label' => 'STEM', 'stem_probability' => 0.71, 'career_interest' => 'ingenieria_ambiental_sanitaria'],
            ['document_number' => '1182574913', 'name' => 'David Valencia', 'email' => 'd-valencia@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 57, 'I' => 67, 'A' => 48, 'S' => 63, 'E' => 80, 'C' => 75], 'academic_scores' => ['mathematics' => 78, 'natural_sciences' => 71], 'academic_context' => $this->academicContext('CESAR', 'CESAR', 'S'), 'academic_predictions' => ['mathematics' => 76.9, 'natural_sciences' => 70.2], 'stem_label' => 'NO STEM', 'stem_probability' => 0.46, 'career_interest' => 'ingenieria_administrativa'],
            ['document_number' => '1198643725', 'name' => 'Manuela Ospina', 'email' => 'm-ospina@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 46, 'I' => 74, 'A' => 65, 'S' => 87, 'E' => 59, 'C' => 52], 'academic_scores' => ['mathematics' => 71, 'natural_sciences' => 76], 'academic_context' => $this->academicContext('ANTIOQUIA', 'ANTIOQUIA', 'N'), 'academic_predictions' => ['mathematics' => 70.8, 'natural_sciences' => 75.4], 'stem_label' => 'STEM', 'stem_probability' => 0.63, 'career_interest' => 'ingenieria_biomedica'],
            ['document_number' => '1205397184', 'name' => 'Tomás Correa', 'email' => 't-correa@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 78, 'I' => 81, 'A' => 41, 'S' => 49, 'E' => 66, 'C' => 70], 'academic_scores' => ['mathematics' => 87, 'natural_sciences' => 83], 'academic_context' => $this->academicContext('NARIÑO', 'NARIÑO', 'S'), 'academic_predictions' => ['mathematics' => 85.5, 'natural_sciences' => 81.7], 'stem_label' => 'STEM', 'stem_probability' => 0.88, 'career_interest' => 'ingenieria_quimica'],
            ['document_number' => '1217483962', 'name' => 'Laura Mejía', 'email' => 'l-mejia@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 33, 'I' => 70, 'A' => 86, 'S' => 76, 'E' => 54, 'C' => 47], 'academic_scores' => ['mathematics' => 66, 'natural_sciences' => 72], 'academic_context' => $this->academicContext('CORDOBA', 'CORDOBA', 'N'), 'academic_predictions' => ['mathematics' => 67.2, 'natural_sciences' => 71.1], 'stem_label' => 'NO STEM', 'stem_probability' => 0.35, 'career_interest' => 'ingenieria_ambiental_sanitaria'],
            ['document_number' => '1226831574', 'name' => 'Julián Ortiz', 'email' => 'j-ortiz@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 64, 'I' => 74, 'A' => 43, 'S' => 52, 'E' => 82, 'C' => 76], 'academic_scores' => ['mathematics' => 82, 'natural_sciences' => 74], 'academic_context' => $this->academicContext('SUCRE', 'SUCRE', 'S'), 'academic_predictions' => ['mathematics' => 80.3, 'natural_sciences' => 73.8], 'stem_label' => 'NO STEM', 'stem_probability' => 0.45, 'career_interest' => 'ingenieria_electrica'],
            ['document_number' => '1231958476', 'name' => 'Sara Pineda', 'email' => 's-pineda@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 40, 'I' => 83, 'A' => 74, 'S' => 67, 'E' => 45, 'C' => 59], 'academic_scores' => ['mathematics' => 77, 'natural_sciences' => 85], 'academic_context' => $this->academicContext('MAGDALENA', 'MAGDALENA', 'N'), 'academic_predictions' => ['mathematics' => 75.8, 'natural_sciences' => 83.6], 'stem_label' => 'STEM', 'stem_probability' => 0.78, 'career_interest' => 'fisica'],
            ['document_number' => '1247693821', 'name' => 'Alejandro Bravo', 'email' => 'a-bravo@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 76, 'I' => 69, 'A' => 37, 'S' => 48, 'E' => 73, 'C' => 80], 'academic_scores' => ['mathematics' => 85, 'natural_sciences' => 79], 'academic_context' => $this->academicContext('PUTUMAYO', 'PUTUMAYO', 'S'), 'academic_predictions' => ['mathematics' => 83.2, 'natural_sciences' => 77.8], 'stem_label' => 'STEM', 'stem_probability' => 0.84, 'career_interest' => 'otras_ingenierias'],
            ['document_number' => '1254381976', 'name' => 'Juliana Cárdenas', 'email' => 'j-cardenas@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 31, 'I' => 72, 'A' => 80, 'S' => 85, 'E' => 60, 'C' => 46], 'academic_scores' => ['mathematics' => 68, 'natural_sciences' => 75], 'academic_context' => $this->academicContext('ARAUCA', 'ARAUCA', 'N'), 'academic_predictions' => ['mathematics' => 69.4, 'natural_sciences' => 74.1], 'stem_label' => 'NO STEM', 'stem_probability' => 0.39, 'career_interest' => 'ingenieria_biomedica'],
            ['document_number' => '1268915743', 'name' => 'Emmanuel Silva', 'email' => 'e-silva@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 70, 'I' => 79, 'A' => 40, 'S' => 54, 'E' => 68, 'C' => 73], 'academic_scores' => ['mathematics' => 86, 'natural_sciences' => 80], 'academic_context' => $this->academicContext('CASANARE', 'CASANARE', 'S'), 'academic_predictions' => ['mathematics' => 84.7, 'natural_sciences' => 79.5], 'stem_label' => 'STEM', 'stem_probability' => 0.86, 'career_interest' => 'ingenieria_agroindustrial_alimentos'],
            ['document_number' => '1273569248', 'name' => 'Natalia Restrepo', 'email' => 'n-restrepo@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 42, 'I' => 85, 'A' => 66, 'S' => 73, 'E' => 50, 'C' => 60], 'academic_scores' => ['mathematics' => 75, 'natural_sciences' => 86], 'academic_context' => $this->academicContext('CHOCO', 'CHOCO', 'N'), 'academic_predictions' => ['mathematics' => 74.6, 'natural_sciences' => 84.2], 'stem_label' => 'STEM', 'stem_probability' => 0.75, 'career_interest' => 'geologia_ciencias_naturales'],
            ['document_number' => '1286743195', 'name' => 'Felipe Castaño', 'email' => 'f-castano@gmail.com', 'gender' => 'hombre', 'scores' => ['R' => 68, 'I' => 76, 'A' => 44, 'S' => 50, 'E' => 78, 'C' => 67], 'academic_scores' => ['mathematics' => 80, 'natural_sciences' => 77], 'academic_context' => $this->academicContext('GUAJIRA', 'GUAJIRA', 'S'), 'academic_predictions' => ['mathematics' => 78.9, 'natural_sciences' => 76.1], 'stem_label' => 'NO STEM', 'stem_probability' => 0.48, 'career_interest' => 'ingenieria_agricola_forestal'],
            ['document_number' => '1292437685', 'name' => 'María José López', 'email' => 'm-lopez@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 36, 'I' => 67, 'A' => 89, 'S' => 80, 'E' => 56, 'C' => 44], 'academic_scores' => ['mathematics' => 65, 'natural_sciences' => 71], 'academic_context' => $this->academicContext('CAQUETA', 'CAQUETA', 'N'), 'academic_predictions' => ['mathematics' => 66.5, 'natural_sciences' => 70.4], 'stem_label' => 'NO STEM', 'stem_probability' => 0.33, 'career_interest' => 'ingenieria_biomedica'],
            ['document_number' => '1305874921', 'name' => 'Paula Sánchez', 'email' => 'p-sanchez@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 39, 'I' => 75, 'A' => 77, 'S' => 83, 'E' => 52, 'C' => 55], 'academic_scores' => ['mathematics' => 72, 'natural_sciences' => 79], 'academic_context' => $this->academicContext('AMAZONAS', 'AMAZONAS', 'N'), 'academic_predictions' => ['mathematics' => 71.8, 'natural_sciences' => 77.9], 'stem_label' => 'STEM', 'stem_probability' => 0.68, 'career_interest' => 'ingenieria_ambiental_sanitaria'],
            ['document_number' => '1317694283', 'name' => 'Gabriela Niño', 'email' => 'g-nino@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 43, 'I' => 80, 'A' => 70, 'S' => 78, 'E' => 48, 'C' => 62], 'academic_scores' => ['mathematics' => 76, 'natural_sciences' => 83], 'academic_context' => $this->academicContext('GUAINIA', 'GUAINIA', 'N'), 'academic_predictions' => ['mathematics' => 75.2, 'natural_sciences' => 81.6], 'stem_label' => 'STEM', 'stem_probability' => 0.73, 'career_interest' => 'biologia_microbiologia'],
            ['document_number' => '1324958176', 'name' => 'Catalina Uribe', 'email' => 'c-uribe@gmail.com', 'gender' => 'mujer', 'scores' => ['R' => 30, 'I' => 73, 'A' => 84, 'S' => 81, 'E' => 57, 'C' => 50], 'academic_scores' => ['mathematics' => 69, 'natural_sciences' => 74], 'academic_context' => $this->academicContext('VAUPES', 'VAUPES', 'N'), 'academic_predictions' => ['mathematics' => 68.7, 'natural_sciences' => 73.3], 'stem_label' => 'NO STEM', 'stem_probability' => 0.36, 'career_interest' => 'ingenieria_biomedica'],
        ];
    }

    /**
     * @return array{estu_depto_reside: string, cole_depto_ubicacion: string, cole_sede_principal: string, estu_nacionalidad: string}
     */
    private function academicContext(string $department, string $schoolDepartment, string $mainCampus): array
    {
        return [
            'estu_depto_reside' => $department,
            'cole_depto_ubicacion' => $schoolDepartment,
            'cole_sede_principal' => $mainCampus,
            'estu_nacionalidad' => 'COLOMBIA',
        ];
    }

    /**
     * @param  array<string, int>  $targetScores
     * @return array<int, int>
     */
    private function answers(array $targetScores, int $seed): array
    {
        $answers = [];
        $dimensions = ['R', 'I', 'A', 'S', 'E', 'C'];

        foreach ($dimensions as $dimensionIndex => $dimension) {
            $targetSum = 8 + (int) round(($targetScores[$dimension] * 32) / 100);
            $base = intdiv($targetSum - 8, 8);
            $remainder = ($targetSum - 8) % 8;
            $dimensionAnswers = array_fill(0, 8, 1 + $base);

            for ($item = 0; $item < $remainder; $item++) {
                $dimensionAnswers[$item]++;
            }

            for ($item = 0; $item < 8; $item++) {
                $answers[($dimensionIndex * 8) + $item + 1] = $dimensionAnswers[$item];
            }
        }

        mt_srand(20261210 + $seed);

        for ($questionId = 49; $questionId <= 81; $questionId++) {
            $answers[$questionId] = mt_rand(1, 5);
        }

        return $answers;
    }
}
