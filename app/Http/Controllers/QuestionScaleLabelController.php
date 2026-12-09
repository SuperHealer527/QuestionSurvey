<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateQuestionScaleLabelsRequest;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;

class QuestionScaleLabelController extends Controller
{
    public function update(UpdateQuestionScaleLabelsRequest $request, Question $question): RedirectResponse
    {
        $question->update($request->validated());

        return back()->with('status', '段階評価の端の文言を更新しました。');
    }
}
