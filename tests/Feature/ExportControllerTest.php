<?php

namespace Tests\Feature;

use App\Enums\QuestionType;
use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\SurveyResponse;
use Tests\TestCase;

class ExportControllerTest extends TestCase
{
    public function test_owner_can_download_excel_compatible_csv(): void
    {
        $user = $this->createOwner();

        $response = $this->actingAs($user)->get(route('exports.answers'));
        $response->assertOk()->assertDownload();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $response->streamedContent());
    }

    public function test_detail_csv_has_one_row_per_response_with_score_and_demographics(): void
    {
        $user = $this->createOwner();
        $primaryQuestion = $this->createButtonQuestion($user->organization);
        $demographicQuestion = Question::factory()->for($user->organization)->create([
            'type' => QuestionType::Combination,
            'axis_one_name' => '年代',
            'axis_one_values' => ['20代以下', '40代'],
            'axis_two_name' => '性別',
            'axis_two_values' => ['男性', '女性'],
        ]);
        $event = $this->createOpenEvent($user->organization, $primaryQuestion);
        $event->update(['secondary_question_id' => $demographicQuestion->id]);
        $link = $this->createLink($user->organization, $event);
        $surveyResponse = SurveyResponse::factory()->for($user->organization)->create([
            'survey_event_id' => $event->id,
            'event_link_id' => $link->id,
            'suspected_rapid' => true,
        ]);
        ResponseAnswer::factory()->create([
            'survey_response_id' => $surveyResponse->id,
            'question_id' => $primaryQuestion->id,
            'question_option_id' => $primaryQuestion->options->first()->id,
        ]);
        ResponseAnswer::factory()->create([
            'survey_response_id' => $surveyResponse->id,
            'question_id' => $demographicQuestion->id,
            'axis_one_value' => '40代',
            'axis_two_value' => '女性',
        ]);

        $response = $this->actingAs($user)->get(route('exports.answers', ['event_ids' => [$event->id]]));
        $rows = $this->csvRows($response->streamedContent());

        $this->assertCount(2, $rows);
        $this->assertSame($primaryQuestion->prompt, $rows[0][7]);
        $this->assertSame('スコア', $rows[0][8]);
        $this->assertSame('年代と性別', $rows[0][9]);
        $this->assertSame('性別', $rows[0][10]);
        $this->assertSame('年代', $rows[0][11]);
        $this->assertSame('連続回答疑い', $rows[0][12]);
        $this->assertSame($primaryQuestion->options->first()->label, $rows[1][7]);
        $this->assertSame('4', $rows[1][8]);
        $this->assertSame('女性 / 40代', $rows[1][9]);
        $this->assertSame('女性', $rows[1][10]);
        $this->assertSame('40代', $rows[1][11]);
        $this->assertSame('はい', $rows[1][12]);
    }

    /** @return array<int, array<int, string|null>> */
    private function csvRows(string $content): array
    {
        $lines = preg_split('/\r\n|\n|\r/', trim(substr($content, 3))) ?: [];

        return array_map(fn (string $line): array => str_getcsv($line, escape: ''), $lines);
    }
}
