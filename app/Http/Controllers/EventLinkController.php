<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventLinkRequest;
use App\Models\EventLink;
use App\Models\SurveyEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class EventLinkController extends Controller
{
    public function store(StoreEventLinkRequest $request, SurveyEvent $surveyEvent): RedirectResponse
    {
        $this->authorize('update', $surveyEvent);
        $surveyEvent->links()->create($request->validated() + [
            'organization_id' => $surveyEvent->organization_id,
            'token' => Str::random(100),
            'is_active' => true,
        ]);

        return back()->with('status', '回答URLを発行しました。');
    }

    public function toggle(EventLink $eventLink): RedirectResponse
    {
        $this->authorize('update', $eventLink);
        $eventLink->update(['is_active' => ! $eventLink->is_active]);

        return back()->with('status', $eventLink->is_active ? '回答受付を再開しました。' : '回答受付を停止しました。');
    }

    public function reissue(EventLink $eventLink): RedirectResponse
    {
        $this->authorize('update', $eventLink);
        $eventLink->update(['token' => Str::random(100), 'is_active' => true]);

        return back()->with('status', '新しい回答URLを再発行しました。以前のURLは無効です。');
    }
}
