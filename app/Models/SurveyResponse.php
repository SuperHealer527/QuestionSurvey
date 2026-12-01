<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\SurveyResponseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['organization_id', 'survey_event_id', 'event_link_id', 'client_submission_id', 'device_key', 'dedupe_key', 'started_at', 'completed_at', 'suspected_rapid', 'ip_hash', 'user_agent'])]
class SurveyResponse extends Model
{
    /** @use HasFactory<SurveyResponseFactory> */
    use BelongsToOrganization, HasFactory;

    public function surveyEvent(): BelongsTo
    {
        return $this->belongsTo(SurveyEvent::class);
    }

    public function eventLink(): BelongsTo
    {
        return $this->belongsTo(EventLink::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ResponseAnswer::class);
    }

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'completed_at' => 'datetime', 'suspected_rapid' => 'boolean'];
    }
}
