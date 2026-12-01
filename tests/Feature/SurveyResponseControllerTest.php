<?php

namespace Tests\Feature;

use App\Enums\LinkMode;
use App\Models\Organization;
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

        $this->get(route('survey.show', $link))->assertOk()->assertSee($question->prompt);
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
}
