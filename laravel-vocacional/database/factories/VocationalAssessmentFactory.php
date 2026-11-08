<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\VocationalAssessment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VocationalAssessment>
 */
class VocationalAssessmentFactory extends Factory
{
    /**
     * Define el estado predeterminado del modelo.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $scores = array_fill_keys(['R', 'I', 'A', 'S', 'E', 'C'], 50);

        return [
            'user_id' => User::factory(),
            'answers' => array_fill_keys(range(1, 81), 3),
            'riasec_scores' => $scores,
            'academic_scores' => ['mathematics' => 60, 'natural_sciences' => 60],
            'result_code' => 'RIA',
            'career_interest' => 'ingenieria_sistemas',
            'questionnaire_version' => 'openpsych-riasec-48-v1',
            'completed_at' => now(),
        ];
    }
}
