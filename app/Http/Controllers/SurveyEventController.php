<?php

namespace App\Http\Controllers;

use App\Enums\LinkMode;
use App\Http\Requests\StoreSurveyEventRequest;
use App\Http\Requests\UpdateSurveyEventRequest;
use App\Models\Question;
use App\Models\SurveyEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SurveyEventController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', SurveyEvent::class);
        $organizationId = auth()->user()->organization_id;
        $events = SurveyEvent::query()->where('organization_id', $organizationId)
            ->with(['primaryQuestion', 'secondaryQuestion', 'links'])
            ->withCount('responses')->latest('starts_at')->paginate(20);
        $questions = Question::query()->where('organization_id', $organizationId)->orderBy('name')->get();
        $selectedEvent = $request->boolean('new')
            ? null
            : SurveyEvent::query()->where('organization_id', $organizationId)
                ->with(['primaryQuestion', 'secondaryQuestion', 'links' => fn ($query) => $query->withCount('responses')])
                ->withCount('responses')
                ->find($request->integer('selected')) ?? $events->first();

        return view('events.index', compact('events', 'questions', 'selectedEvent'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSurveyEventRequest $request): RedirectResponse
    {
        $event = DB::transaction(function () use ($request): SurveyEvent {
            $event = SurveyEvent::query()->create($request->validated() + ['organization_id' => $request->user()->organization_id]);
            $event->links()->create([
                'organization_id' => $request->user()->organization_id,
                'location_name' => 'メイン',
                'mode' => LinkMode::Shared,
                'token' => Str::random(100),
                'is_active' => true,
            ]);

            return $event;
        });

        return redirect()->route('survey-events.index', ['selected' => $event->id])->with('status', 'イベントを作成しました。');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSurveyEventRequest $request, SurveyEvent $surveyEvent): RedirectResponse
    {
        $surveyEvent->update($request->validated());

        return back()->with('status', 'イベントを更新しました。');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SurveyEvent $surveyEvent): RedirectResponse
    {
        $this->authorize('delete', $surveyEvent);
        DB::transaction(function () use ($surveyEvent): void {
            $surveyEvent->links()->delete();
            $surveyEvent->delete();
        });

        return redirect()->route('survey-events.index')->with('status', 'イベントを削除しました。');
    }

    public function duplicate(SurveyEvent $surveyEvent): RedirectResponse
    {
        $this->authorize('view', $surveyEvent);
        abort_unless(auth()->user()->canManage(), 403);
        $copy = DB::transaction(function () use ($surveyEvent): SurveyEvent {
            $copy = $surveyEvent->replicate();
            $copy->name = $surveyEvent->name.'（コピー）';
            $copy->starts_at = now()->addDay()->startOfHour();
            $copy->ends_at = now()->addDays(2)->endOfHour();
            $copy->save();
            $copy->links()->create([
                'organization_id' => $copy->organization_id,
                'location_name' => 'メイン',
                'mode' => LinkMode::Shared,
                'token' => Str::random(100),
                'is_active' => true,
            ]);

            return $copy;
        });

        return redirect()->route('survey-events.index', ['selected' => $copy->id])->with('status', 'イベントを複製しました。');
    }
}
