<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\SurveyResponse;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    public function test_authenticated_user_can_view_dashboard(): void
    {
        $user = $this->createOwner();
        $question = $this->createButtonQuestion($user->organization);
        $this->createOpenEvent($user->organization, $question);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('ダッシュボード')->assertSee($question->prompt);
    }

    public function test_dashboard_displays_japanese_hour_and_detailed_cross_tab_metrics(): void
    {
        $user = $this->createOwner();
        $question = $this->createButtonQuestion($user->organization);
        $secondaryQuestion = Question::factory()->for($user->organization)->create([
            'type' => QuestionType::Combination,
            'axis_one_name' => '年代',
            'axis_one_values' => ['20代以下', '30代'],
            'axis_two_name' => '性別',
            'axis_two_values' => ['男性', '女性'],
        ]);
        $event = $this->createOpenEvent($user->organization, $question);
        $event->update(['secondary_question_id' => $secondaryQuestion->id]);
        $link = $this->createLink($user->organization, $event);
        $response = SurveyResponse::factory()->for($user->organization)->create([
            'survey_event_id' => $event->id,
            'event_link_id' => $link->id,
        ]);
        ResponseAnswer::factory()->create([
            'survey_response_id' => $response->id,
            'question_id' => $question->id,
            'question_option_id' => $question->options->first()->id,
            'answered_at' => now()->startOfDay()->addHours(9),
        ]);
        ResponseAnswer::factory()->create([
            'survey_response_id' => $response->id,
            'question_id' => $secondaryQuestion->id,
            'axis_one_value' => '20代以下',
            'axis_two_value' => '男性',
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('9時')
            ->assertSee('男性（件数・平均点）')
            ->assertSee('1件・4.00点')
            ->assertSee('設置場所（回答リンク）別')
            ->assertSee('最後の回答');
    }

    public function test_scale_composition_uses_distinct_colors_and_displays_the_range(): void
    {
        $user = $this->createOwner();
        $question = Question::factory()->for($user->organization)->create([
            'type' => QuestionType::Scale,
            'scale_min' => 0,
            'scale_max' => 10,
        ]);
        $event = $this->createOpenEvent($user->organization, $question);
        $link = $this->createLink($user->organization, $event);
        foreach ([3, 6, 8, 8] as $score) {
            $response = SurveyResponse::factory()->for($user->organization)->create([
                'survey_event_id' => $event->id,
                'event_link_id' => $link->id,
            ]);
            ResponseAnswer::factory()->create([
                'survey_response_id' => $response->id,
                'question_id' => $question->id,
                'numeric_value' => $score,
            ]);
        }

        $this->actingAs($user)->get(route('dashboard', ['event_ids' => [$event->id]]))
            ->assertOk()
            ->assertSee('10段階評価（0-10）')
            ->assertSee('3：1件（25%）')
            ->assertSee('8：2件（50%）')
            ->assertSee('background:#4f6be8', false)
            ->assertSee('background:#42a5c6', false);
    }

    public function test_composition_displays_percentages_with_and_without_skipped_answers(): void
    {
        $user = $this->createOwner();
        $question = $this->createButtonQuestion($user->organization);
        $event = $this->createOpenEvent($user->organization, $question);
        $link = $this->createLink($user->organization, $event);
        $firstOption = $question->options->first();
        $secondOption = $question->options->last();

        foreach ([$firstOption, $secondOption, $secondOption, null, null, null] as $option) {
            $response = SurveyResponse::factory()->for($user->organization)->create([
                'survey_event_id' => $event->id,
                'event_link_id' => $link->id,
            ]);
            ResponseAnswer::factory()->create([
                'survey_response_id' => $response->id,
                'question_id' => $question->id,
                'question_option_id' => $option?->id,
                'skipped' => $option === null,
            ]);
        }

        $this->actingAs($user)->get(route('dashboard', ['event_ids' => [$event->id]]))
            ->assertOk()
            ->assertSee('実施なし含む')
            ->assertSee('実施なし除く')
            ->assertSee('16.7%')
            ->assertSee('66.7%')
            ->assertSee('対象外')
            ->assertSee('「実施なし（スキップ）」を含む割合と、除いて計算した割合を併記しています。');
    }
}
