@extends('layouts.admin')
@section('title', $selectedQuestion ? '質問の編集' : '新しい質問')
@section('content')
@php
    $editing = $selectedQuestion !== null;
    $template = request()->string('template')->value();
    $templateDefaults = match ($template) {
        'exercise' => ['type' => 'buttons', 'name' => '運動頻度', 'prompt' => '運動する頻度を教えてください'],
        'demographics' => ['type' => 'combination', 'name' => '年代・性別', 'prompt' => 'あなたの年代と性別を教えてください'],
        default => ['type' => 'buttons', 'name' => '満足度', 'prompt' => '本日のイベントはいかがでしたか？'],
    };
    $defaultOptions = $template === 'exercise' ? [
        ['label' => 'ほぼ毎日', 'color' => '#1f4e9a', 'icon' => 'circle', 'score' => 4],
        ['label' => '週に数回', 'color' => '#4a8fd6', 'icon' => 'circle', 'score' => 3],
        ['label' => '月に数回', 'color' => '#c98a0a', 'icon' => 'circle', 'score' => 2],
        ['label' => 'ほとんどしない', 'color' => '#c43d3d', 'icon' => 'circle', 'score' => 1],
    ] : [
        ['label' => 'とても良い', 'color' => '#1f4e9a', 'icon' => 'face-very-happy', 'score' => 4],
        ['label' => '良い', 'color' => '#4a8fd6', 'icon' => 'face-happy', 'score' => 3],
        ['label' => 'いまいち', 'color' => '#c98a0a', 'icon' => 'face-neutral', 'score' => 2],
        ['label' => '悪い', 'color' => '#c43d3d', 'icon' => 'face-sad', 'score' => 1],
    ];
    $iconChoices = [
        'face' => '顔（自動）',
        'face-very-happy' => '顔（大きな笑顔）',
        'face-happy' => '顔（笑顔）',
        'face-neutral' => '顔（普通）',
        'face-sad' => '顔（悲しい）',
        'star' => '星',
        'circle' => '丸',
        'none' => 'なし',
    ];
    $selectedType = old('type', $selectedQuestion?->type?->value ?? $templateDefaults['type']);
    $formOptions = old('options', $selectedQuestion?->options?->map->only(['label', 'color', 'icon', 'score'])->all() ?? $defaultOptions);
    $scaleMinLabel = old('scale_min_label', $editing ? $selectedQuestion->scale_min_label : 'まったく満足していない');
    $scaleMaxLabel = old('scale_max_label', $editing ? $selectedQuestion->scale_max_label : 'とても満足している');
    $scaleLabelsOnly = $editing && $selectedQuestion->answers_count > 0 && $selectedQuestion->type === \App\Enums\QuestionType::Scale;
    $previewOptions = array_slice($formOptions, 0, 10);
    $previewColumns = match (true) {
        count($previewOptions) <= 4 => max(2, count($previewOptions)),
        count($previewOptions) <= 6 => 3,
        count($previewOptions) <= 8 => 4,
        count($previewOptions) === 9 => 3,
        default => 5,
    };
@endphp
<div class="page-head">
    <div><h1 class="page-title">{{ $editing ? '質問の編集' : '新しい質問' }}</h1><p class="page-intro">1つの質問は複数のイベントで使い回せます</p></div>
    @if(auth()->user()->canManage())<a class="button button-link" href="{{ route('questions.index', ['new' => 1]) }}">＋ 新しい質問</a>@endif
</div>
<section class="card question-library">
    <div class="table-wrap"><table class="data-table wide"><thead><tr><th>質問名</th><th>形式</th><th class="number">利用イベント</th><th class="number">回答</th><th></th></tr></thead><tbody>
        @forelse($questions as $question)<tr @class(['selected-row' => $selectedQuestion?->is($question)])><td><strong>{{ $question->name }}</strong><br><span class="hint">{{ Str::limit($question->prompt, 55) }}</span></td><td>{{ $question->typeLabel() }}</td><td class="number">{{ $question->primary_events_count + $question->secondary_events_count }}</td><td class="number">{{ $question->answers_count }}件</td><td><a href="{{ route('questions.index', ['selected' => $question->id]) }}">編集</a></td></tr>@empty<tr><td colspan="5" class="empty-state">質問はまだありません。</td></tr>@endforelse
    </tbody></table></div>{{ $questions->links() }}
</section>
@if(auth()->user()->canManage())
<div class="split question-editor">
    <form class="card stack split-main" method="post" action="{{ $editing ? route('questions.update', $selectedQuestion) : route('questions.store') }}" id="question-form">
        @csrf @if($editing) @method('put') @endif
        <h2 class="card-title">質問の設定</h2>
        @if(! $editing)<div class="row"><span class="field-label">テンプレート：</span><a href="{{ route('questions.index', ['new' => 1, 'template' => 'satisfaction']) }}">満足度</a><a href="{{ route('questions.index', ['new' => 1, 'template' => 'exercise']) }}">運動頻度</a><a href="{{ route('questions.index', ['new' => 1, 'template' => 'demographics']) }}">年代・性別</a></div>@endif
        @if($editing && $selectedQuestion->answers_count > 0)<p class="notice">回答が入った質問は、選択肢と点数を変更できません。変えるときは複製して新しい質問を作ってください。</p>@endif
        <div class="field"><label for="q-name">管理用の質問名</label><input class="input" id="q-name" name="name" value="{{ old('name', $selectedQuestion?->name ?? $templateDefaults['name']) }}" required></div>
        <div class="field"><label for="q-prompt">質問文</label><input class="input" id="q-prompt" name="prompt" value="{{ old('prompt', $selectedQuestion?->prompt ?? $templateDefaults['prompt']) }}" required></div>
        <div class="field">
            <span class="field-label">回答形式</span>
            <div class="row answer-type-options">
                <label><input type="radio" name="type" value="buttons" @checked($selectedType === 'buttons')> ボタン形式（2〜10個）</label>
                <label><input type="radio" name="type" value="scale" @checked($selectedType === 'scale')> 10段階評価</label>
                <label><input type="radio" name="type" value="combination" @checked($selectedType === 'combination')> 組み合わせ（年代×性別など・1タップ）</label>
            </div>
        </div>
        <section class="stack form-section" data-type-panel="buttons">
            <div class="page-head"><h3 class="card-title">選択肢</h3><span class="hint">点数を空にすると、件数と構成比だけを出します</span></div>
            <div id="option-list" class="choice-list">
                @foreach($formOptions as $i => $option)
                    <div class="choice-row" style="--swatch:{{ $option['color'] ?? '#2563eb' }}">
                        <input class="color-swatch" aria-label="選択肢{{ $i + 1 }}の色" type="color" name="options[{{ $i }}][color]" value="{{ $option['color'] ?? '#2563eb' }}">
                        <span class="icon-preview" data-option-icon-preview><x-answer-icon :icon="$option['icon'] ?? 'face'" :index="$i" /></span>
                        <div class="field"><label>選択肢{{ $i + 1 }}の文言</label><input class="input" name="options[{{ $i }}][label]" value="{{ $option['label'] ?? '' }}"></div>
                        <div class="field"><label>点数</label><input class="input" type="number" name="options[{{ $i }}][score]" value="{{ $option['score'] ?? '' }}"></div>
                        <div class="field"><label>アイコン・表情</label><select class="select" name="options[{{ $i }}][icon]">@foreach($iconChoices as $iconValue => $iconLabel)<option value="{{ $iconValue }}" @selected(($option['icon'] ?? 'face') === $iconValue)>{{ $iconLabel }}</option>@endforeach</select></div>
                        <button class="button small remove-option" type="button">削除</button>
                    </div>
                @endforeach
            </div>
            <button class="button dashed" type="button" id="add-option">＋ 選択肢を追加（最大10個）</button>
        </section>
        <section class="stack form-section" data-type-panel="scale">
            <div class="field scale-range-field"><label for="scale-range">評価範囲</label><select class="select" id="scale-range"><option value="1-10" @selected((int) old('scale_min', $selectedQuestion?->scale_min ?? 1) === 1)>10段階評価（1-10）</option><option value="0-10" @selected((int) old('scale_min', $selectedQuestion?->scale_min ?? 1) === 0)>10段階評価（0-10）</option></select></div>
            <input type="hidden" id="scale-min" name="scale_min" value="{{ old('scale_min', $selectedQuestion?->scale_min ?? 1) }}"><input type="hidden" name="scale_max" value="10">
            <div class="scale-label-fields">
                <div class="field"><label for="scale-min-label">最小値（<span data-scale-min-value>{{ old('scale_min', $selectedQuestion?->scale_min ?? 1) }}</span>）の下に表示する文言</label><input class="input" id="scale-min-label" name="scale_min_label" value="{{ $scaleMinLabel }}" maxlength="100" @if($scaleLabelsOnly) form="scale-label-form" @endif><p class="hint">表示しない場合は空欄にしてください</p></div>
                <div class="field"><label for="scale-max-label">最大値（10）の下に表示する文言</label><input class="input" id="scale-max-label" name="scale_max_label" value="{{ $scaleMaxLabel }}" maxlength="100" @if($scaleLabelsOnly) form="scale-label-form" @endif><p class="hint">表示しない場合は空欄にしてください</p></div>
            </div>
            @if($scaleLabelsOnly)<div><button class="button primary" type="submit" form="scale-label-form">端の文言だけ保存する</button><p class="hint">既存の回答・点数・評価範囲には影響しません。</p></div>@endif
        </section>
        <section class="stack form-section" data-type-panel="combination">
            <div class="combination-grid">
                <div class="stack"><div class="field"><label>軸1の名前</label><input class="input" name="axis_one_name" value="{{ old('axis_one_name', $selectedQuestion?->axis_one_name ?? '年代') }}"></div><span class="field-label">軸1の選択肢</span>@for($i = 0; $i < 6; $i++)<input class="input" name="axis_one_values[]" value="{{ old('axis_one_values.'.$i, data_get($selectedQuestion?->axis_one_values, $i, ['20代以下','30代','40代','50代','60代','70代以上'][$i])) }}">@endfor</div>
                <div class="stack"><div class="field"><label>軸2の名前</label><input class="input" name="axis_two_name" value="{{ old('axis_two_name', $selectedQuestion?->axis_two_name ?? '性別') }}"></div><span class="field-label">軸2の選択肢</span>@for($i = 0; $i < 6; $i++)<input class="input" name="axis_two_values[]" value="{{ old('axis_two_values.'.$i, data_get($selectedQuestion?->axis_two_values, $i, ['男性','女性',null,null,null,null][$i])) }}">@endfor</div>
            </div>
            <p class="hint">軸1 × 軸2の回答ボタンが12個以内になるよう設定してください</p>
            <label class="checkbox-row"><input type="hidden" name="allow_skip" value="0"><input type="checkbox" name="allow_skip" value="1" @checked(old('allow_skip', $selectedQuestion?->allow_skip ?? true))> 「答えない」を許可する</label>
            <div class="field"><label>スキップ表示</label><input class="input" name="skip_label" value="{{ old('skip_label', $selectedQuestion?->skip_label ?? '答えない（スキップ）') }}"></div>
        </section>
        <div class="form-grid-3"><div class="field" style="grid-column:span 2"><label>お礼文</label><input class="input" name="thank_you_message" value="{{ old('thank_you_message', $selectedQuestion?->thank_you_message ?? 'ありがとうございました') }}" required></div><div class="field"><label>連打防止（秒）</label><input class="input" type="number" name="cooldown_seconds" min="0" max="60" value="{{ old('cooldown_seconds', $selectedQuestion?->cooldown_seconds ?? 3) }}" required></div></div>
        <p class="notice">回答が入った質問は、選択肢と点数を変更できません。変えるときは複製して新しい質問を作ってください。</p>
        <div class="row"><button class="button primary" type="submit" @disabled($editing && $selectedQuestion->answers_count > 0)>保存する</button>@if($editing)<button class="button" type="submit" form="duplicate-question">複製する</button>@if(($selectedQuestion->primary_events_count + $selectedQuestion->secondary_events_count) === 0)<button class="button danger" type="submit" form="delete-question">この質問を削除</button>@else<button class="button danger" type="button" disabled>この質問を削除</button><span class="hint">利用中のイベントがある質問は、先にイベントを削除してください。</span>@endif @endif</div>
    </form>
    <aside class="card stack split-side preview-card">
        <h2 class="card-title preview-heading">回答画面のプレビュー</h2>
        <div class="device-preview">
            <div class="device-preview-screen" data-preview-panel="buttons">
                <h3 data-preview-prompt>{{ old('prompt', $selectedQuestion?->prompt ?? '本日のイベントはいかがでしたか？') }}</h3>
                <div @class(['preview-answer-grid', 'has-many-options' => count($previewOptions) > 4]) data-preview-options style="--preview-columns:{{ $previewColumns }}">@foreach($previewOptions as $i => $option)<button class="preview-answer" type="button" style="--answer-color:{{ $option['color'] ?? '#1f4e9a' }}"><x-answer-icon :icon="$option['icon'] ?? 'face'" :index="$i" /><strong>{{ $option['label'] ?? '選択肢' }}</strong></button>@endforeach</div>
            </div>
            <div class="device-preview-screen" data-preview-panel="scale" hidden>
                <h3 data-preview-prompt>{{ old('prompt', $selectedQuestion?->prompt ?? '本日のイベントはいかがでしたか？') }}</h3>
                <p class="preview-scale-instruction" data-preview-scale-instruction></p>
                <div class="preview-scale-grid" style="--scale-count:{{ 11 - (int) old('scale_min', $selectedQuestion?->scale_min ?? 1) }}">@for($score = (int) old('scale_min', $selectedQuestion?->scale_min ?? 1); $score <= 10; $score++)<button type="button">{{ $score }}</button>@endfor</div>
                <div class="preview-scale-labels"><span data-preview-scale-min-label>{{ $scaleMinLabel }}</span><span data-preview-scale-max-label>{{ $scaleMaxLabel }}</span></div>
            </div>
            <div class="device-preview-screen" data-preview-panel="combination" hidden>
                <h3 data-preview-prompt>{{ old('prompt', $selectedQuestion?->prompt ?? '本日のイベントはいかがでしたか？') }}</h3>
                @php
                    $previewAxisOneValues = array_slice(array_values(array_filter(old('axis_one_values', $selectedQuestion?->axis_one_values ?? ['20代以下','30代','40代','50代','60代','70代以上']))), 0, 6);
                    $previewAxisTwoValues = array_slice(array_values(array_filter(old('axis_two_values', $selectedQuestion?->axis_two_values ?? ['男性','女性']))), 0, 2);
                    $previewAllowsSkip = (bool) old('allow_skip', $selectedQuestion?->allow_skip ?? true);
                @endphp
                <div class="preview-combination-grid" data-combination-preview style="--axis-columns:{{ count($previewAxisOneValues) }}">@foreach($previewAxisTwoValues as $axisTwo)<div class="preview-combination-row"><strong>{{ $axisTwo }}</strong>@foreach($previewAxisOneValues as $axisOne)<button type="button">{{ $axisOne }}</button>@endforeach</div>@endforeach</div>
                <button class="preview-skip" data-preview-skip type="button" @if(! $previewAllowsSkip) hidden @endif>{{ old('skip_label', $selectedQuestion?->skip_label ?? '答えない（スキップ）') }}</button>
            </div>
        </div>
        <p class="hint" data-preview-hint="default">設定を変えると、ここに回答画面がそのまま表示されます</p>
        <p class="hint" data-preview-hint="combination" hidden>スマホの縦画面では、項目1を縦、項目2を横に並べ替えて表示します</p>
    </aside>
</div>
@if($scaleLabelsOnly)<form id="scale-label-form" method="post" action="{{ route('questions.scale-labels.update', $selectedQuestion) }}">@csrf @method('patch')</form>@endif
@if($editing)<form id="duplicate-question" method="post" action="{{ route('questions.duplicate', $selectedQuestion) }}">@csrf</form>@endif
@if($editing && ($selectedQuestion->primary_events_count + $selectedQuestion->secondary_events_count) === 0)<form id="delete-question" method="post" action="{{ route('questions.destroy', $selectedQuestion) }}" onsubmit="return confirm('この質問を削除しますか？この操作は元に戻せません。')">@csrf @method('delete')</form>@endif
@endif
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const typeInputs = document.querySelectorAll('input[name="type"]');
    const refreshPanels = () => {
        const selected = document.querySelector('input[name="type"]:checked')?.value;
        document.querySelectorAll('[data-type-panel]').forEach(panel => panel.hidden = panel.dataset.typePanel !== selected);
        document.querySelectorAll('[data-preview-panel]').forEach(panel => panel.hidden = panel.dataset.previewPanel !== selected);
        document.querySelectorAll('[data-preview-hint]').forEach(hint => hint.hidden = hint.dataset.previewHint !== (selected === 'combination' ? 'combination' : 'default'));
    };
    typeInputs.forEach(input => input.addEventListener('change', refreshPanels));
    refreshPanels();

    const range = document.querySelector('#scale-range');
    const minimum = document.querySelector('#scale-min');
    const refreshScalePreview = () => {
        minimum.value = range.value.startsWith('0') ? '0' : '1';
        document.querySelector('[data-scale-min-value]').textContent = minimum.value;
        const grid = document.querySelector('.preview-scale-grid');
        if (grid) {
            grid.innerHTML = '';
            grid.style.setProperty('--scale-count', 11 - Number(minimum.value));
            for (let score = Number(minimum.value); score <= 10; score += 1) {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = score;
                grid.append(button);
            }
        }
        const minLabel = document.querySelector('#scale-min-label')?.value.trim() || '';
        const maxLabel = document.querySelector('#scale-max-label')?.value.trim() || '';
        document.querySelector('[data-preview-scale-min-label]').textContent = minLabel;
        document.querySelector('[data-preview-scale-max-label]').textContent = maxLabel;
        const minimumText = minLabel ? `${minimum.value}（${minLabel}）` : minimum.value;
        const maximumText = maxLabel ? `10（${maxLabel}）` : '10';
        document.querySelector('[data-preview-scale-instruction]').textContent = `${minimumText}〜${maximumText}でお答えください`;
    };
    range?.addEventListener('change', refreshScalePreview);
    document.querySelectorAll('#scale-min-label, #scale-max-label').forEach(input => input.addEventListener('input', refreshScalePreview));
    if (range && minimum) refreshScalePreview();

    document.querySelector('#q-prompt')?.addEventListener('input', event => {
        document.querySelectorAll('[data-preview-prompt]').forEach(prompt => prompt.textContent = event.target.value || '質問文');
    });

    const refreshCombinationPreview = () => {
        const preview = document.querySelector('[data-combination-preview]');
        if (!preview) return;
        const axisOneValues = [...document.querySelectorAll('input[name="axis_one_values[]"]')].map(input => input.value.trim()).filter(Boolean).slice(0, 6);
        const axisTwoValues = [...document.querySelectorAll('input[name="axis_two_values[]"]')].map(input => input.value.trim()).filter(Boolean).slice(0, 2);
        preview.innerHTML = '';
        preview.style.setProperty('--axis-columns', Math.max(1, axisOneValues.length));
        axisTwoValues.forEach(axisTwo => {
            const row = document.createElement('div');
            row.className = 'preview-combination-row';
            const heading = document.createElement('strong');
            heading.textContent = axisTwo;
            row.append(heading);
            axisOneValues.forEach(axisOne => {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = axisOne;
                row.append(button);
            });
            preview.append(row);
        });
        const skip = document.querySelector('[data-preview-skip]');
        if (skip) {
            skip.hidden = !document.querySelector('input[name="allow_skip"][type="checkbox"]')?.checked;
            skip.textContent = document.querySelector('input[name="skip_label"]')?.value || '答えない（スキップ）';
        }
    };
    document.querySelectorAll('input[name="axis_one_values[]"], input[name="axis_two_values[]"], input[name="allow_skip"], input[name="skip_label"]').forEach(input => input.addEventListener('input', refreshCombinationPreview));

    const list = document.querySelector('#option-list');
    const optionColumns = count => {
        if (count <= 4) return Math.max(2, count);
        if (count <= 6) return 3;
        if (count <= 8) return 4;
        if (count === 9) return 3;
        return 5;
    };
    const previewIcon = (icon, index) => {
        if (icon === 'none') return '';
        if (icon === 'star') return '<svg aria-hidden="true" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="7" stroke-linejoin="round"><path d="M60 12 74 43 108 47 83 70 90 104 60 87 30 104 37 70 12 47 46 43Z"/></svg>';
        if (icon === 'circle') return '<svg aria-hidden="true" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="8"><circle cx="60" cy="60" r="44"/></svg>';
        const facePaths = {
            'face-very-happy': 'M34 68 Q60 98 86 68',
            'face-happy': 'M38 72 Q60 88 82 72',
            'face-neutral': 'M40 78 H80',
            'face-sad': 'M38 86 Q60 66 82 86',
        };
        const automaticFacePaths = Object.values(facePaths);
        const facePath = facePaths[icon] || automaticFacePaths[index % automaticFacePaths.length];
        return `<svg aria-hidden="true" data-icon="${icon}" viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="7" stroke-linecap="round"><circle cx="60" cy="60" r="50"/><circle cx="42" cy="50" r="4.5" fill="currentColor" stroke="none"/><circle cx="78" cy="50" r="4.5" fill="currentColor" stroke="none"/><path d="${facePath}"/></svg>`;
    };
    const refreshOptionPreview = () => {
        const preview = document.querySelector('[data-preview-options]');
        if (!preview) return;
        const rows = [...list.children].slice(0, 10);
        preview.replaceChildren();
        preview.classList.toggle('has-many-options', rows.length > 4);
        preview.style.setProperty('--preview-columns', optionColumns(rows.length));
        rows.forEach((row, index) => {
            const color = row.querySelector('input[type="color"]')?.value || '#1f4e9a';
            const icon = row.querySelector('select[name$="[icon]"]')?.value || 'face';
            row.style.setProperty('--swatch', color);
            row.querySelector('[data-option-icon-preview]').innerHTML = previewIcon(icon, index);
            const answer = document.createElement('button');
            answer.className = 'preview-answer';
            answer.type = 'button';
            answer.style.setProperty('--answer-color', color);
            answer.innerHTML = `${previewIcon(icon, index)}<strong></strong>`;
            answer.querySelector('strong').textContent = row.querySelector('input[name$="[label]"]')?.value || '選択肢';
            preview.append(answer);
        });
    };
    const bindRemove = button => button.addEventListener('click', () => {
        if (list.children.length > 2) {
            button.closest('.choice-row').remove();
            refreshOptionPreview();
        }
    });
    list?.addEventListener('input', refreshOptionPreview);
    list?.addEventListener('change', refreshOptionPreview);
    document.querySelectorAll('.remove-option').forEach(bindRemove);
    document.querySelector('#add-option')?.addEventListener('click', () => {
        if (list.children.length >= 10) return;
        const index = list.children.length;
        const row = document.createElement('div');
        row.className = 'choice-row';
        row.style.setProperty('--swatch', '#4a8fd6');
        row.innerHTML = `<input class="color-swatch" aria-label="選択肢${index + 1}の色" type="color" name="options[${index}][color]" value="#4a8fd6"><span class="icon-preview" data-option-icon-preview>${previewIcon('face-happy', index)}</span><div class="field"><label>選択肢${index + 1}の文言</label><input class="input" name="options[${index}][label]"></div><div class="field"><label>点数</label><input class="input" type="number" name="options[${index}][score]"></div><div class="field"><label>アイコン・表情</label><select class="select" name="options[${index}][icon]"><option value="face">顔（自動）</option><option value="face-very-happy">顔（大きな笑顔）</option><option value="face-happy" selected>顔（笑顔）</option><option value="face-neutral">顔（普通）</option><option value="face-sad">顔（悲しい）</option><option value="star">星</option><option value="circle">丸</option><option value="none">なし</option></select></div><button class="button small remove-option" type="button">削除</button>`;
        list.append(row);
        bindRemove(row.querySelector('.remove-option'));
        refreshOptionPreview();
    });
    refreshOptionPreview();
});
</script>
@endpush
