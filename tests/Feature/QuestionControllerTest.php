<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\SurveyResponse;
use Tests\TestCase;

class QuestionControllerTest extends TestCase
{
    public function test_question_management_screen_renders(): void
    {
        $user = $this->createOwner();
        $question = $this->createButtonQuestion($user->organization);

        $this->actingAs($user)->get(route('questions.index', ['selected' => $question->id]))
            ->assertOk()
            ->assertSee($question->name)
            ->assertSee('data-preview-panel="buttons"', false)
            ->assertSee('data-preview-panel="scale"', false)
            ->assertSee('data-preview-panel="combination"', false)
            ->assertSee('data-combination-preview', false)
            ->assertSee('data-preview-skip', false)
            ->assertSee('この質問を削除');
    }

    public function test_owner_can_delete_an_unused_question(): void
    {
        $user = $this->createOwner();
        $question = $this->createButtonQuestion($user->organization);

        $this->actingAs($user)->delete(route('questions.destroy', $question))->assertRedirect(route('questions.index'));

        $this->assertSoftDeleted($question);
    }

    public function test_owner_can_create_and_duplicate_a_question(): void
    {
        $user = $this->createOwner();
        $payload = [
            'name' => '満足度', 'prompt' => 'いかがでしたか？', 'type' => 'buttons',
            'thank_you_message' => 'ありがとうございました', 'cooldown_seconds' => 3,
            'options' => [
                ['label' => '良い', 'color' => '#1f4e9a', 'score' => 4],
                ['label' => '悪い', 'color' => '#c43d3d', 'score' => 1],
            ],
        ];

        $this->actingAs($user)->post(route('questions.store'), $payload)->assertRedirect();
        $question = $user->organization->questions()->firstOrFail();
        $this->assertCount(2, $question->options);
        $this->actingAs($user)->post(route('questions.duplicate', $question))->assertRedirect();
        $this->assertDatabaseCount('questions', 2);
    }

    public function test_question_with_answers_cannot_be_changed(): void
    {
        $user = $this->createOwner();
        $question = $this->createButtonQuestion($user->organization);
        $event = $this->createOpenEvent($user->organization, $question);
        $link = $this->createLink($user->organization, $event);
        $response = SurveyResponse::factory()->for($user->organization)->create(['survey_event_id' => $event->id, 'event_link_id' => $link->id]);
        ResponseAnswer::factory()->create(['survey_response_id' => $response->id, 'question_id' => $question->id, 'question_option_id' => $question->options->first()->id]);

        $this->actingAs($user)->put(route('questions.update', $question), [])->assertForbidden();
    }

    public function test_question_templates_are_available(): void
    {
        $user = $this->createOwner();

        $this->actingAs($user)->get(route('questions.index', ['new' => 1, 'template' => 'exercise']))
            ->assertOk()
            ->assertSee('運動する頻度を教えてください')
            ->assertSee('ほぼ毎日')
            ->assertSee('value="circle" selected', false);

        $this->actingAs($user)->get(route('questions.index', ['new' => 1, 'template' => 'demographics']))
            ->assertOk()
            ->assertSee('あなたの年代と性別を教えてください')
            ->assertSee('value="combination" checked', false);
    }

    public function test_scale_question_labels_and_range_are_saved_and_displayed(): void
    {
        $user = $this->createOwner();
        $payload = [
            'name' => 'おすすめ度',
            'prompt' => 'おすすめ度を教えてください',
            'type' => 'scale',
            'scale_min' => 0,
            'scale_max' => 10,
            'scale_min_label' => 'おすすめしない',
            'scale_max_label' => '強くおすすめする',
            'thank_you_message' => 'ありがとうございました',
            'cooldown_seconds' => 3,
        ];

        $this->actingAs($user)->post(route('questions.store'), $payload)->assertRedirect();

        $question = $user->organization->questions()->firstOrFail();
        $this->assertSame('おすすめしない', $question->scale_min_label);
        $this->assertSame('強くおすすめする', $question->scale_max_label);
        $this->actingAs($user)->get(route('questions.index', ['selected' => $question->id]))
            ->assertOk()
            ->assertSee('10段階評価（0-10）')
            ->assertSee('data-preview-scale-min-label', false)
            ->assertSee('おすすめしない');
    }

    public function test_owner_can_update_only_scale_labels_after_answers_exist(): void
    {
        $user = $this->createOwner();
        $question = Question::factory()->for($user->organization)->create([
            'type' => QuestionType::Scale,
            'scale_min' => 0,
            'scale_max' => 10,
            'scale_min_label' => '変更前（小）',
            'scale_max_label' => '変更前（大）',
        ]);
        $event = $this->createOpenEvent($user->organization, $question);
        $link = $this->createLink($user->organization, $event);
        $response = SurveyResponse::factory()->for($user->organization)->create(['survey_event_id' => $event->id, 'event_link_id' => $link->id]);
        ResponseAnswer::factory()->create(['survey_response_id' => $response->id, 'question_id' => $question->id, 'numeric_value' => 8]);

        $this->actingAs($user)->patch(route('questions.scale-labels.update', $question), [
            'scale_min_label' => 'まったくおすすめしない',
            'scale_max_label' => 'とてもおすすめする',
        ])->assertRedirect();

        $question->refresh();
        $this->assertSame('まったくおすすめしない', $question->scale_min_label);
        $this->assertSame('とてもおすすめする', $question->scale_max_label);
        $this->assertSame(0, $question->scale_min);
        $this->assertSame(10, $question->scale_max);
    }

    public function test_owner_cannot_update_scale_labels_for_another_organization(): void
    {
        $user = $this->createOwner();
        $otherQuestion = Question::factory()->create([
            'type' => QuestionType::Scale,
            'scale_min' => 1,
            'scale_max' => 10,
            'scale_min_label' => '変更前',
        ]);

        $this->actingAs($user)->patch(route('questions.scale-labels.update', $otherQuestion), [
            'scale_min_label' => '変更後',
            'scale_max_label' => null,
        ])->assertNotFound();

        $this->assertSame('変更前', $otherQuestion->fresh()->scale_min_label);
    }

    public function test_button_preview_displays_all_options_when_there_are_more_than_four(): void
    {
        $user = $this->createOwner();
        $question = Question::factory()->for($user->organization)->create(['type' => QuestionType::Buttons]);
        foreach (range(1, 6) as $position) {
            $question->options()->create([
                'label' => '選択肢'.$position,
                'color' => '#2563eb',
                'icon' => 'face',
                'score' => $position,
                'position' => $position - 1,
            ]);
        }

        $this->actingAs($user)->get(route('questions.index', ['selected' => $question->id]))
            ->assertOk()
            ->assertSee('has-many-options', false)
            ->assertSee('--preview-columns:3', false)
            ->assertSee('選択肢5')
            ->assertSee('選択肢6');
    }

    public function test_owner_can_select_a_face_expression_for_each_button_option(): void
    {
        $user = $this->createOwner();
        $payload = [
            'name' => '表情確認',
            'prompt' => '表情を選んでください',
            'type' => 'buttons',
            'thank_you_message' => 'ありがとうございました',
            'cooldown_seconds' => 3,
            'options' => [
                ['label' => '満足', 'color' => '#1f4e9a', 'icon' => 'face-very-happy', 'score' => 4],
                ['label' => '不満', 'color' => '#c43d3d', 'icon' => 'face-sad', 'score' => 1],
            ],
        ];

        $this->actingAs($user)->post(route('questions.store'), $payload)->assertRedirect();

        $question = $user->organization->questions()->firstOrFail();
        $this->assertSame(['face-very-happy', 'face-sad'], $question->options()->pluck('icon')->all());
        $this->actingAs($user)->get(route('questions.index', ['selected' => $question->id]))
            ->assertOk()
            ->assertSee('value="face-very-happy" selected', false)
            ->assertSee('value="face-sad" selected', false)
            ->assertSee('data-icon="face-very-happy"', false)
            ->assertSee('data-icon="face-sad"', false);
    }
}
