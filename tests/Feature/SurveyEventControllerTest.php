<?php

namespace Tests\Feature;

use App\Models\ResponseAnswer;
use App\Models\SurveyResponse;
use Tests\TestCase;

class SurveyEventControllerTest extends TestCase
{
    public function test_event_management_screen_renders(): void
    {
        $user = $this->createOwner();
        $question = $this->createButtonQuestion($user->organization);
        $event = $this->createOpenEvent($user->organization, $question);
        $this->createLink($user->organization, $event);

        $this->actingAs($user)->get(route('survey-events.index', ['selected' => $event->id]))
            ->assertOk()
            ->assertSee($event->name)
            ->assertSee('このイベントを削除')
            ->assertSee('＋ 設置場所のリンクを追加')
            ->assertSee('共用端末（何人でも）')
            ->assertSee('QRコード：入口');
    }

    public function test_owner_can_delete_an_event_with_its_responses_hidden_from_management(): void
    {
        $user = $this->createOwner();
        $question = $this->createButtonQuestion($user->organization);
        $event = $this->createOpenEvent($user->organization, $question);
        $link = $this->createLink($user->organization, $event);
        $surveyResponse = SurveyResponse::factory()->for($user->organization)->create([
            'survey_event_id' => $event->id,
            'event_link_id' => $link->id,
        ]);
        ResponseAnswer::factory()->create([
            'survey_response_id' => $surveyResponse->id,
            'question_id' => $question->id,
            'question_option_id' => $question->options->first()->id,
        ]);

        $this->actingAs($user)->delete(route('survey-events.destroy', $event))->assertRedirect(route('survey-events.index'));

        $this->assertSoftDeleted($event);
        $this->assertSoftDeleted($link);
        $this->assertDatabaseHas('survey_responses', ['id' => $surveyResponse->id]);
    }

    public function test_owner_can_create_event_and_issue_link(): void
    {
        $user = $this->createOwner();
        $question = $this->createButtonQuestion($user->organization);
        $payload = ['name' => '展示会', 'venue' => '東京', 'starts_at' => now()->addHour()->toDateTimeString(), 'ends_at' => now()->addDay()->toDateTimeString(), 'primary_question_id' => $question->id];

        $this->actingAs($user)->post(route('survey-events.store'), $payload)->assertRedirect();
        $event = $user->organization->surveyEvents()->firstOrFail();
        $this->actingAs($user)->post(route('event-links.store', $event), ['location_name' => '入口', 'mode' => 'shared'])->assertRedirect();

        $this->assertDatabaseHas('event_links', ['survey_event_id' => $event->id, 'location_name' => '入口']);
    }

    public function test_primary_question_cannot_change_after_start(): void
    {
        $user = $this->createOwner();
        $first = $this->createButtonQuestion($user->organization);
        $second = $this->createButtonQuestion($user->organization);
        $event = $this->createOpenEvent($user->organization, $first);

        $this->actingAs($user)->put(route('survey-events.update', $event), ['name' => $event->name, 'venue' => $event->venue, 'starts_at' => $event->starts_at, 'ends_at' => $event->ends_at, 'primary_question_id' => $second->id])
            ->assertSessionHasErrors('primary_question_id');
    }

    public function test_secondary_question_cannot_change_after_start(): void
    {
        $user = $this->createOwner();
        $primary = $this->createButtonQuestion($user->organization);
        $firstSecondary = $this->createButtonQuestion($user->organization);
        $secondSecondary = $this->createButtonQuestion($user->organization);
        $event = $this->createOpenEvent($user->organization, $primary);
        $event->update(['secondary_question_id' => $firstSecondary->id]);

        $this->actingAs($user)->put(route('survey-events.update', $event), [
            'name' => $event->name,
            'venue' => $event->venue,
            'starts_at' => $event->starts_at,
            'ends_at' => $event->ends_at,
            'primary_question_id' => $primary->id,
            'secondary_question_id' => $secondSecondary->id,
        ])->assertSessionHasErrors('secondary_question_id');
    }

    public function test_duplicating_an_event_issues_a_new_default_link(): void
    {
        $user = $this->createOwner();
        $question = $this->createButtonQuestion($user->organization);
        $event = $this->createOpenEvent($user->organization, $question);

        $this->actingAs($user)->post(route('survey-events.duplicate', $event))->assertRedirect();

        $copy = $user->organization->surveyEvents()->where('id', '!=', $event->id)->firstOrFail();
        $this->assertDatabaseHas('event_links', ['survey_event_id' => $copy->id, 'location_name' => 'メイン']);
    }
}
