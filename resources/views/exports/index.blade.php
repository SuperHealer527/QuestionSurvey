@extends('layouts.admin')
@section('title', 'データ出力')
@section('content')
<div class="page-head"><div><h1 class="page-title">データ出力</h1><p class="page-intro">イベントを選択して、回答明細または集計結果をExcel対応CSVで出力します。</p></div></div>
<form class="card stack" method="get">
    <div class="field"><span class="field-label">対象イベント（未選択の場合はすべて）</span><div class="export-event-list">@foreach($events as $event)<label class="checkbox-row"><input type="checkbox" name="event_ids[]" value="{{ $event->id }}"> {{ $event->name }}（{{ $event->starts_at->format('Y/m/d') }}・{{ $event->venue }}）</label>@endforeach</div></div>
    <div class="row"><button class="button primary" type="submit" formaction="{{ route('exports.answers') }}">回答明細CSV</button><button class="button soft" type="submit" formaction="{{ route('exports.summary') }}">集計結果CSV</button></div>
</form>
@endsection
