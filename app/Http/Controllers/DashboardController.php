<?php

namespace App\Http\Controllers;

use App\Models\EventLink;
use App\Models\SurveyEvent;
use App\Services\DashboardMetrics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, DashboardMetrics $metricsService): View
    {
        $organizationId = $request->user()->organization_id;
        $events = SurveyEvent::query()->where('organization_id', $organizationId)
            ->with(['primaryQuestion.options', 'secondaryQuestion'])->latest('starts_at')->get();
        $selectedIds = collect($request->input('event_ids', []))->map(fn ($id) => (int) $id)->filter();
        $groupName = $request->string('group_name')->trim()->value();
        $selectedEvents = SurveyEvent::query()->where('organization_id', $organizationId)
            ->with(['primaryQuestion.options', 'secondaryQuestion'])
            ->when($selectedIds->isNotEmpty(), fn ($query) => $query->whereIn('id', $selectedIds))
            ->when($selectedIds->isEmpty() && $groupName, fn ($query) => $query->where('group_name', $groupName))
            ->when($selectedIds->isEmpty() && ! $groupName, fn ($query) => $query->latest('starts_at')->limit(1))
            ->get();
        $location = $request->string('location')->trim()->value() ?: null;
        $includeSuspected = ! $request->boolean('exclude_suspected');
        $metrics = $metricsService->forEvents($selectedEvents, $location, $includeSuspected);
        $referenceThreshold = $request->user()->organization->reference_threshold;
        $groups = $events->pluck('group_name')->filter()->unique()->sort()->values();
        $locations = EventLink::query()->where('organization_id', $organizationId)->distinct()->orderBy('location_name')->pluck('location_name');

        return view('dashboard', compact('events', 'selectedIds', 'groupName', 'location', 'includeSuspected', 'referenceThreshold', 'metrics', 'groups', 'locations'));
    }
}
