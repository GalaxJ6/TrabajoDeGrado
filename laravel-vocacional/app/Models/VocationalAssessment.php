<?php

namespace App\Models;

use Database\Factories\VocationalAssessmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'answers', 'riasec_scores', 'academic_scores', 'academic_context', 'academic_predictions', 'riasec_prediction', 'questionnaire_version', 'result_code', 'career_interest', 'completed_at'])]
class VocationalAssessment extends Model
{
    /** @use HasFactory<VocationalAssessmentFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'riasec_scores' => 'array',
            'academic_scores' => 'array',
            'academic_context' => 'array',
            'academic_predictions' => 'array',
            'riasec_prediction' => 'array',
            'completed_at' => 'datetime',
        ];
    }
}
