<?php

namespace Database\Factories;

use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\SurveyResponse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ResponseAnswer>
 */
class ResponseAnswerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'survey_response_id' => SurveyResponse::factory(),
            'question_id' => Question::factory(),
            'question_option_id' => null,
            'numeric_value' => null,
            'axis_one_value' => null,
            'axis_two_value' => null,
            'skipped' => false,
            'answered_at' => now(),
        ];
    }
}
