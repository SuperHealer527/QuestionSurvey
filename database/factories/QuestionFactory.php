<?php

namespace Database\Factories;

use App\Enums\QuestionType;
use App\Models\Organization;
use App\Models\Question;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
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
            'name' => fake()->words(3, true),
            'prompt' => '本日のイベントはいかがでしたか？',
            'type' => QuestionType::Buttons,
            'scale_min' => null,
            'scale_max' => null,
            'scale_min_label' => null,
            'scale_max_label' => null,
            'axis_one_name' => null,
            'axis_one_values' => null,
            'axis_two_name' => null,
            'axis_two_values' => null,
            'allow_skip' => false,
            'skip_label' => '回答しない',
            'thank_you_message' => 'ご回答ありがとうございました',
            'cooldown_seconds' => 3,
        ];
    }
}
