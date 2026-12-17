<?php

namespace App\Services;

use App\Models\Question;
use App\Models\ResponseAnswer;
use App\Models\SurveyEvent;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class DashboardMetrics
{
    /** @param EloquentCollection<int, SurveyEvent> $events
     * @return array<string, mixed>
     */
    public function forEvents(EloquentCollection $events, ?string $location = null, bool $includeSuspected = true): array
    {
        if ($events->isEmpty()) {
            return $this->emptyMetrics();
        }

        $primaryQuestion = $events->first()->primaryQuestion;
        $familyId = $primaryQuestion->familyId();
        $questionIds = Question::query()
            ->where('organization_id', $primaryQuestion->organization_id)
            ->where(fn ($query) => $query->whereKey($familyId)->orWhere('canonical_question_id', $familyId))
            ->pluck('id');
        $eventIds = $events->whereIn('primary_question_id', $questionIds)->modelKeys();
        $answers = ResponseAnswer::query()
            ->whereIn('question_id', $questionIds)
            ->whereHas('surveyResponse', function ($query) use ($eventIds, $location): void {
                $query->whereIn('survey_event_id', $eventIds);
                if ($location) {
                    $query->whereHas('eventLink', fn ($linkQuery) => $linkQuery->where('location_name', $location));
                }
            })
            ->with(['option', 'surveyResponse.eventLink', 'surveyResponse.surveyEvent', 'surveyResponse.answers.question', 'surveyResponse.answers.option'])
            ->get();
        $suspectedCount = $answers->filter(fn (ResponseAnswer $answer) => $answer->surveyResponse->suspected_rapid)->count();
        if (! $includeSuspected) {
            $answers = $answers->reject(fn (ResponseAnswer $answer) => $answer->surveyResponse->suspected_rapid)->values();
        }

        $skippedCount = $answers->where('skipped', true)->count();
        $scores = $answers->map(fn (ResponseAnswer $answer) => $answer->option?->score ?? $answer->numeric_value)->filter(fn ($value) => $value !== null)->map(fn ($value) => (float) $value);
        $rawOptionCounts = $answers->groupBy(fn (ResponseAnswer $answer) => $answer->option?->label ?? ($answer->numeric_value !== null ? (string) (float) $answer->numeric_value : 'スキップ'))
            ->map->count();
        $mostCommon = $rawOptionCounts->sortDesc()->keys()->first();
        $optionOrder = $primaryQuestion->options->pluck('label');
        $optionCounts = $rawOptionCounts->sortBy(function (int $count, string $label) use ($optionOrder): int|float {
            if ($label === 'スキップ') {
                return PHP_INT_MAX;
            }

            $registeredPosition = $optionOrder->search($label);
            if ($registeredPosition !== false) {
                return $registeredPosition;
            }

            return is_numeric($label) ? 10_000 + (float) $label : 20_000;
        });
        $secondaryQuestion = $events->first(fn (SurveyEvent $event) => $event->secondaryQuestion !== null)?->secondaryQuestion;
        $secondaryAnswers = $secondaryQuestion
            ? $answers->filter(fn (ResponseAnswer $answer) => $answer->surveyResponse->surveyEvent->secondary_question_id !== null)
                ->map(function (ResponseAnswer $answer): ?ResponseAnswer {
                    $secondaryQuestionId = $answer->surveyResponse->surveyEvent->secondary_question_id;

                    return $secondaryQuestionId === null
                        ? null
                        : $answer->surveyResponse->answers->firstWhere('question_id', $secondaryQuestionId);
                })
            : collect();

        return [
            'answer_count' => $answers->count(),
            'answer_count_excluding_skips' => $answers->count() - $skippedCount,
            'skipped_count' => $skippedCount,
            'average_score' => $scores->isEmpty() ? null : round($scores->average(), 2),
            'most_common' => $mostCommon,
            'option_counts' => $optionCounts,
            'hourly_counts' => $answers->groupBy(fn (ResponseAnswer $answer) => $answer->answered_at->format('H:00'))->map->count()->sortKeys(),
            'location_counts' => $answers->groupBy(fn (ResponseAnswer $answer) => $answer->surveyResponse->eventLink->location_name)->map->count()->sortDesc(),
            'location_summaries' => $this->locationSummaries($answers),
            'cross_tab' => $this->crossTab($answers),
            'cross_tab_summary' => $this->crossTabSummary($answers, $secondaryQuestion?->axis_one_values ?? [], $secondaryQuestion?->axis_two_values ?? []),
            'cross_tab_breakdown' => $this->crossTabBreakdown($answers),
            'cross_tab_axis_one_name' => $secondaryQuestion?->axis_one_name ?? '年代',
            'cross_tab_axis_two_name' => $secondaryQuestion?->axis_two_name ?? '性別',
            'cross_tab_axis_two_values' => collect($secondaryQuestion?->axis_two_values ?? []),
            'secondary_skipped_count' => $secondaryAnswers->filter(fn (?ResponseAnswer $answer) => $answer?->skipped)->count(),
            'secondary_timeout_count' => $secondaryQuestion ? $secondaryAnswers->filter(fn (?ResponseAnswer $answer) => $answer === null)->count() : 0,
            'suspected_count' => $suspectedCount,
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

    /**
     * @param  Collection<int, ResponseAnswer>  $answers
     * @param  array<int, string>  $axisOneValues
     * @param  array<int, string>  $axisTwoValues
     * @return Collection<string, Collection<string, array{count: int, average_score: float|null}>>
     */
    private function crossTabSummary(Collection $answers, array $axisOneValues, array $axisTwoValues): Collection
    {
        $summaries = [];
        foreach (array_filter($axisOneValues) as $axisOne) {
            foreach (array_filter($axisTwoValues) as $axisTwo) {
                $summaries[$axisOne][$axisTwo] = ['count' => 0, 'scores' => []];
            }
        }

        foreach ($answers as $answer) {
            $secondary = $answer->surveyResponse->answers
                ->first(fn (ResponseAnswer $candidate) => $candidate->question_id !== $answer->question_id && ! $candidate->skipped);
            if (! $secondary?->axis_one_value || ! $secondary->axis_two_value) {
                continue;
            }

            $axisOne = $secondary->axis_one_value;
            $axisTwo = $secondary->axis_two_value;
            $summaries[$axisOne][$axisTwo] ??= ['count' => 0, 'scores' => []];
            $summaries[$axisOne][$axisTwo]['count']++;
            $score = $answer->option?->score ?? $answer->numeric_value;
            if ($score !== null) {
                $summaries[$axisOne][$axisTwo]['scores'][] = (float) $score;
            }
        }

        return collect($summaries)->map(function (array $columns): Collection {
            return collect($columns)->map(function (array $summary): array {
                return [
                    'count' => $summary['count'],
                    'average_score' => $summary['scores'] === [] ? null : round(collect($summary['scores'])->average(), 2),
                ];
            });
        });
    }

    /**
     * @param  Collection<int, ResponseAnswer>  $answers
     * @return Collection<string, Collection<string, int>>
     */
    private function crossTabBreakdown(Collection $answers): Collection
    {
        $breakdown = collect();
        foreach ($answers as $answer) {
            $secondary = $answer->surveyResponse->answers
                ->first(fn (ResponseAnswer $candidate) => $candidate->question_id !== $answer->question_id && ! $candidate->skipped);
            if (! $secondary?->axis_one_value) {
                continue;
            }

            $label = $answer->option?->label ?? (string) $answer->numeric_value;
            $counts = $breakdown->get($secondary->axis_one_value, collect());
            $counts->put($label, ((int) $counts->get($label, 0)) + 1);
            $breakdown->put($secondary->axis_one_value, $counts);
        }

        return $breakdown;
    }

    /**
     * @param  Collection<int, ResponseAnswer>  $answers
     * @return Collection<string, array{answer_count: int, average_score: float|null, last_answer_at: mixed}>
     */
    private function locationSummaries(Collection $answers): Collection
    {
        return $answers->groupBy(fn (ResponseAnswer $answer) => $answer->surveyResponse->eventLink->location_name)
            ->map(function (Collection $locationAnswers): array {
                $scores = $locationAnswers->map(fn (ResponseAnswer $answer) => $answer->option?->score ?? $answer->numeric_value)
                    ->filter(fn ($score) => $score !== null)
                    ->map(fn ($score) => (float) $score);

                return [
                    'answer_count' => $locationAnswers->count(),
                    'average_score' => $scores->isEmpty() ? null : round($scores->average(), 2),
                    'last_answer_at' => $locationAnswers->max('answered_at'),
                ];
            });
    }

    /** @return array<string, mixed> */
    private function emptyMetrics(): array
    {
        return [
            'answer_count' => 0,
            'answer_count_excluding_skips' => 0,
            'skipped_count' => 0,
            'average_score' => null,
            'most_common' => null,
            'option_counts' => collect(),
            'hourly_counts' => collect(),
            'location_counts' => collect(),
            'location_summaries' => collect(),
            'cross_tab' => collect(),
            'cross_tab_summary' => collect(),
            'cross_tab_breakdown' => collect(),
            'cross_tab_axis_one_name' => '年代',
            'cross_tab_axis_two_name' => '性別',
            'cross_tab_axis_two_values' => collect(),
            'secondary_skipped_count' => 0,
            'secondary_timeout_count' => 0,
            'suspected_count' => 0,
            'question' => null,
            'compatible_event_ids' => [],
        ];
    }
}
