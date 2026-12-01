<?php

namespace Tests;

use App\Enums\LinkMode;
use App\Enums\QuestionType;
use App\Enums\UserRole;
use App\Models\EventLink;
use App\Models\Organization;
use App\Models\Question;
use App\Models\SurveyEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use LazilyRefreshDatabase;

    protected function createOwner(?Organization $organization = null): User
    {
        $organization ??= Organization::factory()->create();

        return User::factory()->for($organization)->create(['role' => UserRole::Owner]);
    }

    protected function createButtonQuestion(Organization $organization): Question
    {
        $question = Question::factory()->for($organization)->create(['type' => QuestionType::Buttons]);
        $question->options()->createMany([
            ['label' => '良い', 'color' => '#1f4e9a', 'score' => 4, 'position' => 0],
            ['label' => '悪い', 'color' => '#c43d3d', 'score' => 1, 'position' => 1],
        ]);

        return $question;
    }

    protected function createOpenEvent(Organization $organization, Question $question): SurveyEvent
    {
        return SurveyEvent::factory()->for($organization)->create([
            'primary_question_id' => $question->id,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ]);
    }

    protected function createLink(Organization $organization, SurveyEvent $event, LinkMode $mode = LinkMode::Shared): EventLink
    {
        return EventLink::query()->create([
            'organization_id' => $organization->id,
            'survey_event_id' => $event->id,
            'location_name' => '入口',
            'mode' => $mode,
            'token' => Str::random(100),
            'is_active' => true,
        ]);
    }
}
