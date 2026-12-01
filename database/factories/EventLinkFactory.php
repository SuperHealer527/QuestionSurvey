<?php

namespace Database\Factories;

use App\Enums\LinkMode;
use App\Models\EventLink;
use App\Models\Organization;
use App\Models\SurveyEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<EventLink>
 */
class EventLinkFactory extends Factory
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
            'location_name' => '入口',
            'mode' => LinkMode::Shared,
            'token' => Str::random(100),
            'is_active' => true,
        ];
    }
}
