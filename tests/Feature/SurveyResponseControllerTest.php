<?php

namespace Tests\Feature;

use App\Enums\LinkMode;
use App\Enums\QuestionType;
use App\Models\Organization;
use App\Models\Question;
use Illuminate\Support\Str;
use Tests\TestCase;

class SurveyResponseControllerTest extends TestCase
{
    public function test_public_question_screen_and_qr_are_rendered(): void
    {
        $organization = Organization::factory()->create();
        $owner = $this->createOwner($organization);
        $question = $this->createButtonQuestion($organization);
        $event = $this->createOpenEvent($organization, $question);
        $link = $this->createLink($organization, $event);

        $response = $this->get(route('survey.show', $link))
            ->assertOk()
            ->assertSee($question->prompt)
            ->assertSee('survey-title-slot', false)
            ->assertSee('survey-meta-footer', false)
            ->assertSee('data-offline-readiness', false)
            ->assertSee('オフライン利用の準備ができました')
            ->assertSee('offlineUrls', false);
        $content = $response->getContent();
        $this->assertLessThan(strpos($content, 'survey-meta-footer'), strpos($content, 'survey-title-slot'));
        $this->assertGreaterThan(strpos($content, 'survey-meta-footer'), strpos($content, 'data-offline-readiness'));
        $this->actingAs($owner)->get(route('event-links.qr', $link))->assertOk()->assertHeader('content-type', 'image/svg+xml');
    }

    public function test_shared_link_accepts_idempotent_answers(): void
    {
        $organization = Organization::factory()->create();
        $question = $this->createButtonQuestion($organization);
        $event = $this->createOpenEvent($organization, $question);
        $link = $this->createLink($organization, $event);
        $payload = ['client_submission_id' => (string) Str::uuid(), 'device_key' => Str::random(32), 'question_id' => $question->id, 'option_id' => $question->options->first()->id];

        $this->postJson(route('api.survey-responses.store', $link), $payload)->assertOk()->assertJsonPath('completed', true);
        $this->postJson(route('api.survey-responses.store', $link), $payload)->assertOk();
        $this->assertDatabaseCount('survey_responses', 1);
        $this->assertDatabaseCount('response_answers', 1);
    }

    public function test_personal_link_rejects_second_submission_from_same_device(): void
    {
        $organization = Organization::factory()->create();
        $question = $this->createButtonQuestion($organization);
        $event = $this->createOpenEvent($organization, $question);
        $link = $this->createLink($organization, $event, LinkMode::Personal);
        $device = Str::random(32);
        $base = ['device_key' => $device, 'question_id' => $question->id, 'option_id' => $question->options->first()->id];

        $this->postJson(route('api.survey-responses.store', $link), $base + ['client_submission_id' => (string) Str::uuid()])->assertOk();
        $this->postJson(route('api.survey-responses.store', $link), $base + ['client_submission_id' => (string) Str::uuid()])->assertUnprocessable();
    }

    public function test_secondary_screen_is_cached_without_a_server_response_for_offline_answering(): void
    {
        $organization = Organization::factory()->create();
        $primary = $this->createButtonQuestion($organization);
        $secondary = $this->createButtonQuestion($organization);
        $event = $this->createOpenEvent($organization, $primary);
        $event->update(['secondary_question_id' => $secondary->id]);
        $link = $this->createLink($organization, $event);

        $this->get(route('survey.show', ['eventLink' => $link, 'question' => 'secondary', 'offline' => 1]))
            ->assertOk()
            ->assertSee($secondary->prompt)
            ->assertSee('data-secondary="1"', false);
    }

    public function test_scale_screen_displays_configured_endpoint_labels(): void
    {
        $organization = Organization::factory()->create();
        $question = Question::factory()->for($organization)->create([
            'type' => QuestionType::Scale,
            'scale_min' => 0,
            'scale_max' => 10,
            'scale_min_label' => '痛みなし',
            'scale_max_label' => '最高に痛い',
        ]);
        $event = $this->createOpenEvent($organization, $question);
        $link = $this->createLink($organization, $event);

        $this->get(route('survey.show', $link))
            ->assertOk()
            ->assertSee('0（痛みなし）〜10（最高に痛い）でお答えください')
            ->assertSee('痛みなし')
            ->assertSee('最高に痛い');
    }

    public function test_button_screen_balances_ten_options_across_five_columns(): void
    {
        $organization = Organization::factory()->create();
        $question = Question::factory()->for($organization)->create(['type' => QuestionType::Buttons]);
        foreach (range(1, 10) as $position) {
            $question->options()->create([
                'label' => '回答'.$position,
                'color' => '#2563eb',
                'icon' => 'none',
                'position' => $position - 1,
            ]);
        }
        $event = $this->createOpenEvent($organization, $question);
        $link = $this->createLink($organization, $event);

        $this->get(route('survey.show', $link))
            ->assertOk()
            ->assertSee('answer-grid-many', false)
            ->assertSee('--answer-columns:5', false)
            ->assertSee('回答5')
            ->assertSee('回答10');
    }

    public function test_button_screen_displays_the_selected_face_expressions(): void
    {
        $organization = Organization::factory()->create();
        $question = $this->createButtonQuestion($organization);
        $question->options[0]->update(['icon' => 'face-very-happy']);
        $question->options[1]->update(['icon' => 'face-sad']);
        $event = $this->createOpenEvent($organization, $question);
        $link = $this->createLink($organization, $event);

        $this->get(route('survey.show', $link))
            ->assertOk()
            ->assertSee('data-icon="face-very-happy"', false)
            ->assertSee('M34 68 Q60 98 86 68', false)
            ->assertSee('data-icon="face-sad"', false)
            ->assertSee('M38 86 Q60 66 82 86', false);
    }
}
