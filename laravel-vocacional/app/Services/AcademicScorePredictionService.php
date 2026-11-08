<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use UnexpectedValueException;

class AcademicScorePredictionService
{
    /**
     * @param  array<string, int|string>  $context
     * @param  array<string, int>  $riasecScores
     * @return array{scores: array<string, float>, riasec_prediction: array{model: string, label: string, stem_probability: float, is_proxy: bool}}
     */
    public function predict(array $context, array $riasecScores): array
    {
        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->post(
                rtrim((string) config('services.vocational_ml.url'), '/').'/predict',
                [
                    ...$context,
                    'riasec_scores' => $riasecScores,
                ],
            )
            ->throw();
        $scores = $response->json('scores');
        $riasecPrediction = $response->json('riasec_classification');

        if (
            $response->json('model') !== 'Random Forest'
            || ! is_array($scores)
            || ! is_array($riasecPrediction)
        ) {
            throw new UnexpectedValueException('The academic prediction service returned an invalid response.');
        }

        $validatedScores = Validator::make($scores, [
            'natural_sciences' => ['required', 'numeric', 'between:0,100'],
            'global' => ['required', 'numeric', 'between:0,500'],
            'english' => ['required', 'numeric', 'between:0,100'],
            'critical_reading' => ['required', 'numeric', 'between:0,100'],
            'mathematics' => ['required', 'numeric', 'between:0,100'],
            'social_studies' => ['required', 'numeric', 'between:0,100'],
        ])->validate();
        $validatedRiasecPrediction = Validator::make($riasecPrediction, [
            'model' => ['required', 'string', 'in:Random Forest,KNN'],
            'label' => ['required', 'string', 'in:STEM,No STEM'],
            'stem_probability' => ['required', 'numeric', 'between:0,1'],
            'is_proxy' => ['required', 'boolean', 'accepted'],
        ])->validate();

        return [
            'scores' => array_map(static fn (int|float|string $score): float => (float) $score, $validatedScores),
            'riasec_prediction' => [
                'model' => $validatedRiasecPrediction['model'],
                'label' => $validatedRiasecPrediction['label'],
                'stem_probability' => (float) $validatedRiasecPrediction['stem_probability'],
                'is_proxy' => (bool) $validatedRiasecPrediction['is_proxy'],
            ],
        ];
    }
}
