<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuestionOption>
 */
class QuestionOptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'question_id' => Question::factory(),
            'label' => fake()->randomElement(['とても満足', '満足', '普通', '不満']),
            'color' => fake()->randomElement(['#1d4ed8', '#16a34a', '#f59e0b', '#dc2626']),
            'icon' => null,
            'score' => fake()->numberBetween(1, 5),
            'position' => 0,
        ];
    }
}
