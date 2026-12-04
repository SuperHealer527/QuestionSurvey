<?php

namespace Tests\Feature;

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
}
