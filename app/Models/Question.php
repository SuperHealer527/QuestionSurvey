<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['organization_id', 'canonical_question_id', 'name', 'prompt', 'type', 'scale_min', 'scale_max', 'scale_min_label', 'scale_max_label', 'axis_one_name', 'axis_one_values', 'axis_two_name', 'axis_two_values', 'allow_skip', 'skip_label', 'thank_you_message', 'cooldown_seconds'])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use BelongsToOrganization, HasFactory, SoftDeletes;

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position');
    }

    public function canonicalQuestion(): BelongsTo
    {
        return $this->belongsTo(self::class, 'canonical_question_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(self::class, 'canonical_question_id');
    }

    public function familyId(): int
    {
        return $this->canonical_question_id ?? $this->id;
    }

    public function typeLabel(): string
    {
        if ($this->type !== QuestionType::Scale) {
            return $this->type->label();
        }

        return sprintf('10段階評価（%d-%d）', $this->scale_min, $this->scale_max);
    }

    public function primaryEvents(): HasMany
    {
        return $this->hasMany(SurveyEvent::class, 'primary_question_id');
    }

    public function secondaryEvents(): HasMany
    {
        return $this->hasMany(SurveyEvent::class, 'secondary_question_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ResponseAnswer::class);
    }

    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'axis_one_values' => 'array',
            'axis_two_values' => 'array',
            'allow_skip' => 'boolean',
            'scale_min' => 'integer',
            'scale_max' => 'integer',
            'cooldown_seconds' => 'integer',
        ];
    }
}
