<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\SurveyEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

#[Fillable(['organization_id', 'primary_question_id', 'secondary_question_id', 'name', 'group_name', 'venue', 'starts_at', 'ends_at'])]
class SurveyEvent extends Model
{
    /** @use HasFactory<SurveyEventFactory> */
    use BelongsToOrganization, HasFactory, SoftDeletes;

    public function primaryQuestion(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'primary_question_id');
    }

    public function secondaryQuestion(): BelongsTo
    {
        return $this->belongsTo(Question::class, 'secondary_question_id');
    }

    public function links(): HasMany
    {
        return $this->hasMany(EventLink::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }

    public function isOpen(): bool
    {
        return $this->isOpenAt(now());
    }

    public function isOpenAt(Carbon $dateTime): bool
    {
        return $dateTime->betweenIncluded($this->starts_at, $this->ends_at);
    }

    public function hasStarted(): bool
    {
        return now()->greaterThanOrEqualTo($this->starts_at);
    }

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }
}
