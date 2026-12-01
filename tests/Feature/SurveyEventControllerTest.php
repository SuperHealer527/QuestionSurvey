<?php

namespace Tests\Feature;

use Tests\TestCase;

class SurveyEventControllerTest extends TestCase
{
    public function test_event_management_screen_renders(): void
    {
        $user = $this->createOwner();
        $question = $this->createButtonQuestion($user->organization);
        $event = $this->createOpenEvent($user->organization, $question);
        $this->createLink($user->organization, $event);

        $this->actingAs($user)->get(route('survey-events.index', ['selected' => $event->id]))->assertOk()->assertSee($event->name);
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
}
