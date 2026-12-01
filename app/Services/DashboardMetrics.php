<?php

namespace App\Services;

use App\Models\ResponseAnswer;
use App\Models\SurveyEvent;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class DashboardMetrics
{
    /** @param EloquentCollection<int, SurveyEvent> $events
     * @return array<string, mixed>
     */
    public function forEvents(EloquentCollection $events, ?string $location = null): array
    {
        if ($events->isEmpty()) {
            return $this->emptyMetrics();
        }

        $questionId = $events->first()->primary_question_id;
        $eventIds = $events->where('primary_question_id', $questionId)->modelKeys();
        $answers = ResponseAnswer::query()
            ->where('question_id', $questionId)
            ->whereHas('surveyResponse', function ($query) use ($eventIds, $location): void {
                $query->whereIn('survey_event_id', $eventIds);
                if ($location) {
                    $query->whereHas('eventLink', fn ($linkQuery) => $linkQuery->where('location_name', $location));
                }
            })
            ->with(['option', 'surveyResponse.eventLink', 'surveyResponse.answers.question', 'surveyResponse.answers.option'])
            ->get();

        $scores = $answers->map(fn (ResponseAnswer $answer) => $answer->option?->score ?? $answer->numeric_value)->filter(fn ($value) => $value !== null)->map(fn ($value) => (float) $value);
        $optionCounts = $answers->groupBy(fn (ResponseAnswer $answer) => $answer->option?->label ?? ($answer->numeric_value !== null ? (string) (float) $answer->numeric_value : 'スキップ'))
            ->map->count()->sortDesc();

        return [
            'answer_count' => $answers->count(),
            'average_score' => $scores->isEmpty() ? null : round($scores->average(), 2),
            'most_common' => $optionCounts->keys()->first(),
            'option_counts' => $optionCounts,
            'hourly_counts' => $answers->groupBy(fn (ResponseAnswer $answer) => $answer->answered_at->format('H:00'))->map->count()->sortKeys(),
            'location_counts' => $answers->groupBy(fn (ResponseAnswer $answer) => $answer->surveyResponse->eventLink->location_name)->map->count()->sortDesc(),
            'cross_tab' => $this->crossTab($answers),
            'question' => $events->first()->primaryQuestion,
            'compatible_event_ids' => $eventIds,
        ];
    }

    /** @param Collection<int, ResponseAnswer> $answers
     * @return Collection<string, Collection<string, int>>
     */
    private function crossTab(Collection $answers): Collection
    {
        $rows = collect();
        foreach ($answers as $answer) {
            $secondary = $answer->surveyResponse->answers
                ->first(fn (ResponseAnswer $candidate) => $candidate->question_id !== $answer->question_id && ! $candidate->skipped);
            if (! $secondary) {
                continue;
            }
            $row = collect([$secondary->axis_one_value, $secondary->axis_two_value])->filter()->join(' / ');
            $column = $answer->option?->label ?? (string) (float) $answer->numeric_value;
            if ($row !== '') {
                $current = $rows->get($row, collect());
                $current->put($column, ((int) $current->get($column, 0)) + 1);
                $rows->put($row, $current);
            }
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    private function emptyMetrics(): array
    {
        return [
            'answer_count' => 0,
            'average_score' => null,
            'most_common' => null,
            'option_counts' => collect(),
            'hourly_counts' => collect(),
            'location_counts' => collect(),
            'cross_tab' => collect(),
            'question' => null,
            'compatible_event_ids' => [],
        ];
    }
}
