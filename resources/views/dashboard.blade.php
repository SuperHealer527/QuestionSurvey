@extends('layouts.admin')
@section('title', 'ダッシュボード')
@section('content')
<div class="page-head">
    <h1 class="page-title">ダッシュボード</h1>
    <a class="button button-link" href="{{ route('exports.answers', ['event_ids' => $selectedIds->all()]) }}"><svg class="button-icon" aria-hidden="true" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 2v9M5 7.5 9 11.5 13 7.5M3 15h12"/></svg>CSVを出力</a>
</div>
<form class="card filter-card dashboard-filter-card stack" method="get" aria-label="絞り込み">
    <div class="filter-grid">
        <div class="field">
            <span class="field-label filter-label">イベント（複数選択できます）</span>
            <details class="multi-dropdown">
                <summary>{{ $selectedIds->isEmpty() ? 'イベントを選択' : $selectedIds->count().'件のイベントを選択中' }}</summary>
                <div class="multi-dropdown-panel">@foreach($events as $event)<label><input type="checkbox" name="event_ids[]" value="{{ $event->id }}" @checked($selectedIds->contains($event->id))> <span>{{ $event->name }}（{{ $event->starts_at->format('Y/m/d') }}・{{ $event->venue }}）</span></label>@endforeach</div>
            </details>
        </div>
        <div class="field"><label for="group">催し名でまとめて選ぶ</label><select id="group" class="select" name="group_name"><option value="">選択しない</option>@foreach($groups as $group)<option value="{{ $group }}" @selected($groupName === $group)>{{ $group }}</option>@endforeach</select></div>
        <div class="field"><label for="location">設置場所（回答リンク）</label><select id="location" class="select" name="location"><option value="">すべての設置場所</option>@foreach($locations as $item)<option value="{{ $item }}" @selected($location === $item)>{{ $item }}</option>@endforeach</select></div>
    </div>
    <div class="tags">
        <span class="field-label filter-label">選択中：</span>
        @forelse($events->whereIn('id', $selectedIds) as $event)<span class="tag">{{ $event->name }}（{{ $event->starts_at->format('n/j') }}）</span>@empty<span class="hint">最新のイベント</span>@endforelse
        <span class="hint">合算できるのは同じ質問を使ったイベントだけです</span>
        <label class="checkbox-row"><input type="checkbox" name="exclude_suspected" value="1" @checked(! $includeSuspected)> 連続回答疑いを除外</label>
        <button class="button small primary filter-submit" type="submit">表示する</button>
    </div>
</form>
@if($metrics['question'])
<p class="question-summary"><strong>質問：</strong>{{ $metrics['question']->prompt }} <span class="hint">（{{ $metrics['question']->typeLabel() }}）</span></p>
<div class="stat-grid">
    <article class="stat-card"><p class="stat-label">回答数 @if($metrics['answer_count'] < $referenceThreshold)<span class="status scheduled">参考値</span>@endif</p><p class="stat-value">{{ number_format($metrics['answer_count']) }}<small>件</small></p>@if($metrics['suspected_count'] > 0)<p class="hint">連続回答疑い {{ $metrics['suspected_count'] }}件</p>@endif</article>
    @if($metrics['average_score'] !== null)<article class="stat-card"><p class="stat-label">平均点</p><p class="stat-value">{{ number_format($metrics['average_score'], 2) }}<small>点@if($metrics['question']->options->max('score'))（{{ $metrics['question']->options->max('score') }}点満点）@endif</small></p></article>@endif
    <article class="stat-card"><p class="stat-label">最も多い回答</p><p class="stat-value">{{ $metrics['most_common'] ?? '—' }}</p></article>
</div>
<div class="chart-grid">
    <section class="card stack">
        <h2 class="card-title">構成比</h2>
        @php
            $scaleColors = ['#4f6be8', '#4a8fd6', '#42a5c6', '#40ad91', '#74ad55', '#c2a83d', '#d58d36', '#d66b4e', '#cd5267', '#aa568d', '#765aa6'];
            $answerColors = $metrics['option_counts']->keys()->mapWithKeys(function ($label, $index) use ($metrics, $scaleColors) {
                $registeredColor = $metrics['question']->options->firstWhere('label', $label)?->color;

                return [$label => $registeredColor ?? ($label === 'スキップ' ? '#aab2c0' : $scaleColors[$index % count($scaleColors)])];
            });
        @endphp
        @if($metrics['option_counts']->isNotEmpty())<div class="share-bar" aria-label="回答の構成比">@foreach($metrics['option_counts'] as $label => $count)<span style="flex:{{ $count }};background:{{ $answerColors->get($label) }}" title="{{ $label }}：{{ $count }}件（{{ $metrics['answer_count'] ? round($count / $metrics['answer_count'] * 100, 1) : 0 }}%）"></span>@endforeach</div>@endif
        <div class="table-wrap"><table class="data-table composition-table"><thead><tr><th>選択肢</th><th class="number">件数</th><th class="number">割合<br>（実施なし含む）</th><th class="number">割合<br>（実施なし除く）</th></tr></thead><tbody>@forelse($metrics['option_counts'] as $label => $count)@php($includedPercentage = $metrics['answer_count'] ? round($count / $metrics['answer_count'] * 100, 1) : 0)@php($excludedPercentage = $label !== 'スキップ' && $metrics['answer_count_excluding_skips'] ? round($count / $metrics['answer_count_excluding_skips'] * 100, 1) : null)<tr><td><span class="legend" style="--legend-color:{{ $answerColors->get($label) }}">{{ $label }}</span></td><td class="number">{{ $count }}件</td><td class="number">{{ $includedPercentage }}%</td><td class="number">{{ $excludedPercentage === null ? '対象外' : $excludedPercentage.'%' }}</td></tr>@empty<tr><td colspan="4" class="empty-state">回答はまだありません。</td></tr>@endforelse</tbody></table></div>
        @if($metrics['skipped_count'] > 0)<p class="hint">「実施なし（スキップ）」を含む割合と、除いて計算した割合を併記しています。</p>@endif
    </section>
    <section class="card stack"><div class="page-head"><h2 class="card-title">時間帯別の回答数</h2><p class="hint">受付時間内を1時間ごと</p></div><div class="bar-chart">@php($maxHour = max(1, (int) $metrics['hourly_counts']->max()))@foreach($metrics['hourly_counts'] as $hour => $count)<span class="bar-column" style="--height:{{ max(4, round($count / $maxHour * 100)) }}%" data-label="{{ (int) $hour }}時" title="{{ $count }}件"></span>@endforeach</div><div class="bar-space"></div></section>
</div>
<section class="card stack dashboard-detail-card">
    <div class="page-head dashboard-detail-head"><h2 class="card-title">年代・性別ごとの回答（2問目とのクロス集計）</h2><p class="hint">2問目：「答えない」{{ $metrics['secondary_skipped_count'] }}件・時間切れ {{ $metrics['secondary_timeout_count'] }}件</p></div>
    <div class="table-wrap"><table class="data-table wide cross-summary-table"><thead><tr><th>{{ $metrics['cross_tab_axis_one_name'] }}</th>@foreach($metrics['cross_tab_axis_two_values'] as $axisTwo)<th class="number">{{ $axisTwo }}（件数・平均点）</th>@endforeach</tr></thead><tbody>
        @forelse($metrics['cross_tab_summary'] as $axisOne => $columns)
            @php($breakdownId = 'cross-breakdown-'.$loop->index)
            <tr class="cross-summary-row" tabindex="0" role="button" aria-expanded="false" aria-controls="{{ $breakdownId }}" data-cross-toggle="{{ $breakdownId }}"><td>{{ $axisOne }}</td>@foreach($metrics['cross_tab_axis_two_values'] as $axisTwo)@php($summary = $columns->get($axisTwo, ['count' => 0, 'average_score' => null]))<td class="number">{{ $summary['count'] }}件・{{ $summary['average_score'] === null ? '—' : number_format($summary['average_score'], 2).'点' }}</td>@endforeach</tr>
            <tr id="{{ $breakdownId }}" hidden><td colspan="{{ 1 + max(1, $metrics['cross_tab_axis_two_values']->count()) }}">@forelse($metrics['cross_tab_breakdown']->get($axisOne, collect()) as $label => $count)<span class="tag">{{ $label }} {{ $count }}件</span>@empty<span class="hint">回答はありません。</span>@endforelse</td></tr>
        @empty<tr><td colspan="{{ 1 + max(1, $metrics['cross_tab_axis_two_values']->count()) }}" class="empty-state">組み合わせ形式の2問目データはまだありません。</td></tr>@endforelse
    </tbody></table></div>
    <p class="hint">行を押すと、その年代・性別の1問目の構成比を表示します</p>
</section>
<section class="card stack dashboard-detail-card"><h2 class="card-title">設置場所（回答リンク）別</h2><div class="table-wrap"><table class="data-table wide"><thead><tr><th>設置場所</th><th class="number">回答数</th><th class="number">平均点</th><th class="number">最後の回答</th></tr></thead><tbody>@forelse($metrics['location_summaries'] as $name => $summary)<tr><td>{{ $name }}</td><td class="number">{{ $summary['answer_count'] }}件</td><td class="number">{{ $summary['average_score'] === null ? '—' : number_format($summary['average_score'], 2).'点' }}</td><td class="number">{{ $summary['last_answer_at']?->format('Y/m/d H:i') ?? '—' }}</td></tr>@empty<tr><td colspan="4" class="empty-state">回答はまだありません。</td></tr>@endforelse</tbody></table></div></section>
@else
<section class="card empty-state">イベントを作成すると、ここに回答集計が表示されます。</section>
@endif
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-cross-toggle]').forEach(row => {
    const toggle = () => {
        const detail = document.getElementById(row.dataset.crossToggle);
        detail.hidden = !detail.hidden;
        row.setAttribute('aria-expanded', detail.hidden ? 'false' : 'true');
    };
    row.addEventListener('click', toggle);
    row.addEventListener('keydown', event => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            toggle();
        }
    });
});
window.setTimeout(() => window.location.reload(), 60000);
</script>
@endpush
