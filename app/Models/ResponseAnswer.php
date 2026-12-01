<?php

namespace App\Models;

use Database\Factories\ResponseAnswerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['survey_response_id', 'question_id', 'question_option_id', 'numeric_value', 'axis_one_value', 'axis_two_value', 'skipped', 'answered_at'])]
class ResponseAnswer extends Model
{
    /** @use HasFactory<ResponseAnswerFactory> */
    use HasFactory;

    public function surveyResponse(): BelongsTo
    {
        return $this->belongsTo(SurveyResponse::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(QuestionOption::class, 'question_option_id');
    }

    protected function casts(): array
    {
        return ['numeric_value' => 'decimal:2', 'skipped' => 'boolean', 'answered_at' => 'datetime'];
    }
}
