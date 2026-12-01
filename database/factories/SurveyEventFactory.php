<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Question;
use App\Models\SurveyEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SurveyEvent>
 */
class SurveyEventFactory extends Factory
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
            'primary_question_id' => Question::factory(),
            'secondary_question_id' => null,
            'name' => fake()->words(3, true),
            'group_name' => '2026年キャンペーン',
            'venue' => fake()->city().'会場',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addDay(),
        ];
    }
}
