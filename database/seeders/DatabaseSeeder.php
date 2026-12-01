<?php

namespace Database\Seeders;

use App\Enums\LinkMode;
use App\Enums\QuestionType;
use App\Enums\UserRole;
use App\Models\EventLink;
use App\Models\Organization;
use App\Models\Question;
use App\Models\SurveyEvent;
use App\Models\SurveyResponse;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $organization = Organization::query()->create(['name' => 'デモ株式会社', 'slug' => 'demo']);
        User::query()->create([
            'organization_id' => $organization->id,
            'name' => '管理者',
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => UserRole::Owner,
        ]);

        $satisfaction = Question::query()->create([
            'organization_id' => $organization->id,
            'name' => 'イベント満足度',
            'prompt' => '本日のイベントはいかがでしたか？',
            'type' => QuestionType::Buttons,
            'thank_you_message' => 'ご回答ありがとうございました',
            'cooldown_seconds' => 3,
        ]);
        foreach ([['とても良い', '#1f4e9a', 4], ['良い', '#4a8fd6', 3], ['いまいち', '#c98a0a', 2], ['悪い', '#c43d3d', 1]] as $position => [$label, $color, $score]) {
            $satisfaction->options()->create(compact('label', 'color', 'score', 'position'));
        }

        $demographics = Question::query()->create([
            'organization_id' => $organization->id,
            'name' => '年代・性別',
            'prompt' => '年代と性別を教えてください',
            'type' => QuestionType::Combination,
            'axis_one_name' => '年代',
            'axis_one_values' => ['20代以下', '30代', '40代', '50代', '60代', '70代以上'],
            'axis_two_name' => '性別',
            'axis_two_values' => ['男性', '女性'],
            'allow_skip' => true,
            'skip_label' => '回答しない',
            'thank_you_message' => 'ご回答ありがとうございました',
            'cooldown_seconds' => 3,
        ]);

        $event = SurveyEvent::query()->create([
            'organization_id' => $organization->id,
            'primary_question_id' => $satisfaction->id,
            'secondary_question_id' => $demographics->id,
            'name' => 'サンプルイベント',
            'group_name' => '冬季キャンペーン',
            'venue' => '東京会場',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
        ]);
        $link = EventLink::query()->create([
            'organization_id' => $organization->id,
            'survey_event_id' => $event->id,
            'location_name' => '入口 iPad',
            'mode' => LinkMode::Shared,
            'token' => Str::random(100),
            'is_active' => true,
        ]);

        foreach (range(1, 24) as $index) {
            $response = SurveyResponse::query()->create([
                'organization_id' => $organization->id,
                'survey_event_id' => $event->id,
                'event_link_id' => $link->id,
                'client_submission_id' => (string) Str::uuid(),
                'device_key' => hash('sha256', 'demo-'.$index),
                'started_at' => now()->subHours(random_int(1, 20)),
                'completed_at' => now()->subHours(random_int(0, 19)),
            ]);
            $option = $satisfaction->options[$index % 4];
            $response->answers()->create(['question_id' => $satisfaction->id, 'question_option_id' => $option->id, 'numeric_value' => $option->score, 'answered_at' => now()->subHours(random_int(0, 19))]);
            $response->answers()->create(['question_id' => $demographics->id, 'axis_one_value' => $demographics->axis_one_values[$index % 6], 'axis_two_value' => $demographics->axis_two_values[$index % 2], 'answered_at' => now()->subHours(random_int(0, 19))]);
        }
    }
}
