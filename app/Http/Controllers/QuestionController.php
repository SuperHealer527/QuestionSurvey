<?php

namespace App\Http\Controllers;

use App\Enums\QuestionType;
use App\Http\Requests\StoreQuestionRequest;
use App\Http\Requests\UpdateQuestionRequest;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuestionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Question::class);
        $questions = Question::query()
            ->where('organization_id', auth()->user()->organization_id)
            ->withCount(['answers', 'primaryEvents', 'secondaryEvents'])
            ->latest()
            ->paginate(20);
        $selectedQuestion = $request->boolean('new')
            ? null
            : Question::query()->where('organization_id', auth()->user()->organization_id)
                ->with('options')->withCount(['answers', 'primaryEvents', 'secondaryEvents'])->find($request->integer('selected')) ?? $questions->first()?->load('options');

        return view('questions.index', compact('questions', 'selectedQuestion'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreQuestionRequest $request): RedirectResponse
    {
        $question = DB::transaction(function () use ($request): Question {
            $data = $this->questionData($request->validated());
            $options = Arr::pull($data, 'options', []);
            $question = Question::query()->create($data + ['organization_id' => $request->user()->organization_id]);
            $this->syncOptions($question, $options);

            return $question;
        });

        return redirect()->route('questions.index', ['selected' => $question->id])->with('status', '質問を作成しました。');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateQuestionRequest $request, Question $question): RedirectResponse
    {
        DB::transaction(function () use ($request, $question): void {
            $data = $this->questionData($request->validated());
            $options = Arr::pull($data, 'options', []);
            $question->update($data);
            $question->options()->delete();
            $this->syncOptions($question, $options);
        });

        return back()->with('status', '質問を更新しました。');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Question $question): RedirectResponse
    {
        $this->authorize('delete', $question);
        if ($question->primaryEvents()->exists() || $question->secondaryEvents()->exists()) {
            return back()->withErrors(['question' => 'イベントで使用中の質問は削除できません。']);
        }
        $question->delete();

        return redirect()->route('questions.index')->with('status', '質問を削除しました。');
    }

    public function duplicate(Question $question): RedirectResponse
    {
        $this->authorize('view', $question);
        abort_unless(auth()->user()->canManage(), 403);
        $copy = DB::transaction(function () use ($question): Question {
            $copy = $question->replicate();
            $copy->canonical_question_id = $question->familyId();
            $copy->name = $question->name.'（コピー）';
            $copy->save();
            foreach ($question->options as $option) {
                $copy->options()->create($option->only(['label', 'color', 'icon', 'score', 'position']));
            }

            return $copy;
        });

        return redirect()->route('questions.index', ['selected' => $copy->id])->with('status', '質問を複製しました。');
    }

    /** @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function questionData(array $data): array
    {
        $data['allow_skip'] = (bool) ($data['allow_skip'] ?? false);
        $data['options'] = array_values(array_filter($data['options'] ?? [], fn (array $option) => filled($option['label'] ?? null)));
        $data['axis_one_values'] = array_values(array_filter($data['axis_one_values'] ?? [], fn ($value) => filled($value)));
        $data['axis_two_values'] = array_values(array_filter($data['axis_two_values'] ?? [], fn ($value) => filled($value)));
        $type = QuestionType::from($data['type']);
        if ($type !== QuestionType::Scale) {
            $data['scale_min'] = $data['scale_max'] = null;
            $data['scale_min_label'] = $data['scale_max_label'] = null;
        }
        if ($type !== QuestionType::Combination) {
            $data['axis_one_name'] = $data['axis_one_values'] = null;
            $data['axis_two_name'] = $data['axis_two_values'] = null;
        }
        if ($type !== QuestionType::Buttons) {
            $data['options'] = [];
        }

        return $data;
    }

    /** @param array<int, array<string, mixed>> $options */
    private function syncOptions(Question $question, array $options): void
    {
        foreach (array_values($options) as $position => $option) {
            $question->options()->create([
                'label' => $option['label'],
                'color' => $option['color'] ?? '#2563eb',
                'icon' => $option['icon'] ?? null,
                'score' => $option['score'] ?? null,
                'position' => $position,
            ]);
        }
    }
}
