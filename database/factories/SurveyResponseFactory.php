<?php

namespace Database\Factories;

use App\Models\EventLink;
use App\Models\Organization;
use App\Models\SurveyEvent;
use App\Models\SurveyResponse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SurveyResponse>
 */
class SurveyResponseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'survey_event_id' => SurveyEvent::factory(),
            'event_link_id' => EventLink::factory(),
            'client_submission_id' => (string) Str::uuid(),
            'device_key' => hash('sha256', Str::random()),
            'dedupe_key' => null,
            'started_at' => now(),
            'completed_at' => now(),
            'ip_hash' => null,
            'user_agent' => 'Laravel test',
        ];
    }
}
