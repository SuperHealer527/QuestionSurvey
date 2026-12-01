<?php

namespace App\Models;

use App\Enums\LinkMode;
use App\Models\Concerns\BelongsToOrganization;
use Database\Factories\EventLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['organization_id', 'survey_event_id', 'location_name', 'mode', 'token', 'is_active'])]
class EventLink extends Model
{
    /** @use HasFactory<EventLinkFactory> */
    use BelongsToOrganization, HasFactory, SoftDeletes;

    public function getRouteKeyName(): string
    {
        return 'token';
    }

    public function surveyEvent(): BelongsTo
    {
        return $this->belongsTo(SurveyEvent::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }

    protected function casts(): array
    {
        return ['mode' => LinkMode::class, 'is_active' => 'boolean'];
    }
}
