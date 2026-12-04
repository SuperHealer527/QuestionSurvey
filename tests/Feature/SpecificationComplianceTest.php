<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\EventLink;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\SurveyEvent;
use App\Models\SurveyResponse;
use App\Models\User;
use App\Services\DashboardMetrics;
use Illuminate\Support\Str;
use Tests\TestCase;

class SpecificationComplianceTest extends TestCase
{
    public function test_an_offline_answer_pressed_during_the_event_is_accepted_after_the_event_ends(): void
    {
        $organization = $this->createOwner()->organization;
        $question = $this->createButtonQuestion($organization);
        $event = $this->createOpenEvent($organization, $question);
        $link = $this->createLink($organization, $event);
        $pressedAt = now()->subMinutes(30);
        $event->update(['starts_at' => now()->subHour(), 'ends_at' => now()->subMinute()]);

        $this->postJson(route('api.survey-responses.store', $link), [
            'client_submission_id' => (string) Str::uuid(),
            'device_key' => Str::random(32),
            'question_id' => $question->id,
            'option_id' => $question->options->first()->id,
            'answered_at' => $pressedAt->toIso8601String(),
        ])->assertOk();

        $this->assertDatabaseHas('response_answers', [
            'question_id' => $question->id,
            'answered_at' => $pressedAt->format('Y-m-d H:i:s'),
        ]);
    }

    public function test_secondary_question_skip_and_timeout_are_counted_separately(): void
    {
        $organization = $this->createOwner()->organization;
        $primary = $this->createButtonQuestion($organization);
        $secondary = $this->createButtonQuestion($organization);
        $secondary->update(['allow_skip' => true]);
        $event = $this->createOpenEvent($organization, $primary);
        $event->update(['secondary_question_id' => $secondary->id]);
        $link = $this->createLink($organization, $event);

        $timeoutSubmission = (string) Str::uuid();
        $this->submitButtonAnswer($link, $primary, $timeoutSubmission, 'timeout-device');

        $skippedSubmission = (string) Str::uuid();
        $this->submitButtonAnswer($link, $primary, $skippedSubmission, 'skip-device');
        $this->postJson(route('api.survey-responses.store', $link), [
            'client_submission_id' => $skippedSubmission,
            'device_key' => str_pad('skip-device', 32, 'x'),
            'question_id' => $secondary->id,
            'skipped' => true,
        ])->assertOk();

        $events = SurveyEvent::query()->whereKey($event->id)->with(['primaryQuestion', 'secondaryQuestion'])->get();
        $metrics = app(DashboardMetrics::class)->forEvents($events);

        $this->assertSame(1, $metrics['secondary_skipped_count']);
        $this->assertSame(1, $metrics['secondary_timeout_count']);
    }

    public function test_duplicated_question_versions_are_combined_in_dashboard_metrics(): void
    {
        $organization = $this->createOwner()->organization;
        $original = $this->createButtonQuestion($organization);
        $copy = $original->replicate();
        $copy->canonical_question_id = $original->id;
        $copy->name = 'Copied question';
        $copy->save();
        foreach ($original->options as $option) {
            $copy->options()->create($option->only(['label', 'color', 'icon', 'score', 'position']));
        }

        $firstEvent = $this->createOpenEvent($organization, $original);
        $secondEvent = $this->createOpenEvent($organization, $copy);
        $firstLink = $this->createLink($organization, $firstEvent);
        $secondLink = $this->createLink($organization, $secondEvent);
        $this->submitButtonAnswer($firstLink, $original, (string) Str::uuid(), 'first-device');
        $this->submitButtonAnswer($secondLink, $copy->load('options'), (string) Str::uuid(), 'second-device');

        $events = SurveyEvent::query()->whereIn('id', [$firstEvent->id, $secondEvent->id])
            ->with(['primaryQuestion', 'secondaryQuestion'])->get();
        $metrics = app(DashboardMetrics::class)->forEvents($events);

        $this->assertSame(2, $metrics['answer_count']);
        $this->assertEqualsCanonicalizing([$firstEvent->id, $secondEvent->id], $metrics['compatible_event_ids']);
    }

    public function test_rapid_repeated_answer_is_marked_and_can_be_excluded(): void
    {
        $organization = $this->createOwner()->organization;
        $question = $this->createButtonQuestion($organization);
        $question->update(['cooldown_seconds' => 10]);
        $event = $this->createOpenEvent($organization, $question);
        $link = $this->createLink($organization, $event);
        $this->submitButtonAnswer($link, $question, (string) Str::uuid(), 'same-device', now()->subSeconds(2)->toIso8601String());
        $this->submitButtonAnswer($link, $question, (string) Str::uuid(), 'same-device', now()->subSecond()->toIso8601String());

        $this->assertSame(1, SurveyResponse::query()->where('suspected_rapid', true)->count());
        $events = SurveyEvent::query()->whereKey($event->id)->with(['primaryQuestion', 'secondaryQuestion'])->get();
        $metrics = app(DashboardMetrics::class)->forEvents($events, includeSuspected: false);

        $this->assertSame(1, $metrics['answer_count']);
        $this->assertSame(1, $metrics['suspected_count']);
    }

    public function test_dashboard_composition_uses_registered_order_and_places_skip_last(): void
    {
        $organization = $this->createOwner()->organization;
        $question = $this->createButtonQuestion($organization);
        $question->update(['allow_skip' => true]);
        $event = $this->createOpenEvent($organization, $question);
        $link = $this->createLink($organization, $event);
        $firstOption = $question->options->first();
        $secondOption = $question->options->last();

        foreach ([$secondOption, $secondOption, $firstOption, null] as $option) {
            $surveyResponse = SurveyResponse::factory()->for($organization)->create([
                'survey_event_id' => $event->id,
                'event_link_id' => $link->id,
            ]);
            ResponseAnswer::factory()->create([
                'survey_response_id' => $surveyResponse->id,
                'question_id' => $question->id,
                'question_option_id' => $option?->id,
                'skipped' => $option === null,
            ]);
        }

        $events = SurveyEvent::query()->whereKey($event->id)->with(['primaryQuestion', 'secondaryQuestion'])->get();
        $metrics = app(DashboardMetrics::class)->forEvents($events);

        $this->assertSame([$firstOption->label, $secondOption->label, 'スキップ'], $metrics['option_counts']->keys()->all());
        $this->assertSame($secondOption->label, $metrics['most_common']);
    }

    public function test_viewer_can_open_dashboard_but_not_management_or_exports(): void
    {
        $owner = $this->createOwner();
        $viewer = User::factory()->for($owner->organization)->create(['role' => UserRole::Viewer]);

        $this->actingAs($viewer)->get(route('dashboard'))->assertOk();
        $this->actingAs($viewer)->get(route('questions.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('survey-events.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('exports.answers'))->assertForbidden();
        $this->actingAs($viewer)->get(route('exports.summary'))->assertForbidden();
    }

    public function test_detail_and_summary_exports_are_excel_compatible_utf8_csv(): void
    {
        $owner = $this->createOwner();
        $question = $this->createButtonQuestion($owner->organization);
        $event = $this->createOpenEvent($owner->organization, $question);
        $link = $this->createLink($owner->organization, $event);
        $this->submitButtonAnswer($link, $question, (string) Str::uuid(), 'export-device');

        $detail = $this->actingAs($owner)->get(route('exports.answers', ['event_ids' => [$event->id]]));
        $summary = $this->actingAs($owner)->get(route('exports.summary', ['event_ids' => [$event->id]]));

        $detail->assertOk();
        $summary->assertOk();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $detail->streamedContent());
        $this->assertStringStartsWith("\xEF\xBB\xBF", $summary->streamedContent());
        $this->assertStringContainsString($event->name, $summary->streamedContent());
    }

    private function submitButtonAnswer(EventLink $link, Question $question, string $submissionId, string $deviceKey, ?string $answeredAt = null): void
    {
        $payload = [
            'client_submission_id' => $submissionId,
            'device_key' => str_pad($deviceKey, 32, 'x'),
            'question_id' => $question->id,
            'option_id' => $question->options->first()->id,
        ];
        if ($answeredAt !== null) {
            $payload['answered_at'] = $answeredAt;
        }

        $this->postJson(route('api.survey-responses.store', $link), $payload)->assertOk();
    }
}
