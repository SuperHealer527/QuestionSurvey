@extends('layouts.admin')
@section('title', 'ダッシュボード')
@section('content')
<div class="page-head"><div><h1 class="page-title">ダッシュボード</h1><p class="page-intro">同じ1問目を使用したイベントをまとめて集計できます。</p></div><a class="button button-link" href="{{ route('exports.answers', ['event_ids' => $selectedIds->all()]) }}">⇩ CSVを出力</a></div>
<form class="card filter-card stack" method="get">
    <div class="filter-grid">
        <div class="field"><label for="events">イベント（複数選択）</label><select id="events" class="select multi-select" name="event_ids[]" multiple>@foreach($events as $event)<option value="{{ $event->id }}" @selected($selectedIds->contains($event->id))>{{ $event->name }}（{{ $event->starts_at->format('Y/m/d') }}・{{ $event->venue }}）</option>@endforeach</select></div>
        <div class="field"><label for="group">催し名でまとめて選ぶ</label><select id="group" class="select" name="group_name"><option value="">選択しない</option>@foreach($groups as $group)<option value="{{ $group }}" @selected($groupName === $group)>{{ $group }}</option>@endforeach</select></div>
        <div class="field"><label for="location">設置場所（回答リンク）</label><select id="location" class="select" name="location"><option value="">すべての設置場所</option>@foreach($locations as $item)<option value="{{ $item }}" @selected($location === $item)>{{ $item }}</option>@endforeach</select></div>
    </div>
    <div class="row"><button class="button primary" type="submit">集計する</button><a class="button button-link" href="{{ route('dashboard') }}">条件をクリア</a><span class="hint">Ctrl / ⌘キーで複数イベントを選択できます。</span></div>
</form>
@if($metrics['question'])
<p class="question-summary"><strong>質問：</strong>{{ $metrics['question']->prompt }} <span class="hint">（{{ $metrics['question']->type->label() }}）</span></p>
<div class="stat-grid">
    <article class="stat-card"><p class="stat-label">回答数</p><p class="stat-value">{{ number_format($metrics['answer_count']) }}<small>件</small></p></article>
    <article class="stat-card"><p class="stat-label">平均点</p><p class="stat-value">{{ $metrics['average_score'] ?? '—' }}@if($metrics['average_score'] !== null)<small>点</small>@endif</p></article>
    <article class="stat-card"><p class="stat-label">最も多い回答</p><p class="stat-value">{{ $metrics['most_common'] ?? '—' }}</p></article>
</div>
<div class="chart-grid">
    <section class="card stack"><h2 class="card-title">構成比</h2><div class="table-wrap"><table class="data-table"><thead><tr><th>選択肢</th><th class="number">件数</th><th class="number">割合</th></tr></thead><tbody>@forelse($metrics['option_counts'] as $label => $count)<tr><td>{{ $label }}</td><td class="number">{{ $count }}件</td><td class="number">{{ $metrics['answer_count'] ? round($count / $metrics['answer_count'] * 100, 1) : 0 }}%</td></tr>@empty<tr><td colspan="3" class="empty-state">回答はまだありません。</td></tr>@endforelse</tbody></table></div></section>
    <section class="card stack"><h2 class="card-title">時間帯別の回答数</h2><div class="bar-chart">@php($maxHour = max(1, (int) $metrics['hourly_counts']->max()))@foreach($metrics['hourly_counts'] as $hour => $count)<span class="bar-column" style="--height:{{ max(4, round($count / $maxHour * 100)) }}%" data-label="{{ $hour }}" title="{{ $count }}件"></span>@endforeach</div><div class="bar-space"></div></section>
</div>
<section class="card stack"><h2 class="card-title">2問目とのクロス集計</h2><div class="table-wrap"><table class="data-table wide"><thead><tr><th>属性</th><th>1問目の回答内訳</th></tr></thead><tbody>@forelse($metrics['cross_tab'] as $row => $columns)<tr><td>{{ $row }}</td><td>@foreach($columns as $column => $count)<span class="tag">{{ $column }} {{ $count }}件</span> @endforeach</td></tr>@empty<tr><td colspan="2" class="empty-state">組み合わせ形式の2問目データはまだありません。</td></tr>@endforelse</tbody></table></div></section>
<section class="card stack"><h2 class="card-title">設置場所（回答リンク）別</h2><div class="table-wrap"><table class="data-table"><thead><tr><th>設置場所</th><th class="number">回答数</th></tr></thead><tbody>@forelse($metrics['location_counts'] as $name => $count)<tr><td>{{ $name }}</td><td class="number">{{ $count }}件</td></tr>@empty<tr><td colspan="2" class="empty-state">回答はまだありません。</td></tr>@endforelse</tbody></table></div></section>
@else
<section class="card empty-state">イベントを作成すると、ここに回答集計が表示されます。</section>
@endif
@endsection
