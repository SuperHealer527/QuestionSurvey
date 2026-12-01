<?php

namespace App\Http\Controllers;

use App\Models\SurveyEvent;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExportIndexController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()->canManage(), 403);
        $events = SurveyEvent::query()
            ->where('organization_id', $request->user()->organization_id)
            ->latest('starts_at')
            ->get();

        return view('exports.index', compact('events'));
    }
}
