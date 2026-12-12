@extends('layouts.app')
@use('App\Services\Support\Format')
@section('title', __('ui.nav.history'))
@section('content')
  <div class="page-head"><div><h1>{{ __('ui.nav.history') }}</h1><p class="muted">{{ __('ui.history.lead') }}</p></div></div>
  <x-errors :list="$history['errors']" />
  @if (! count($history['items']))
    <div class="card empty-state">{{ __('ui.history.empty') }}</div>
  @else
  <input type="search" class="search" data-filter="#hist" placeholder="{{ __('ui.filter') }}" style="margin-bottom:0.9rem">
  <div class="table-wrap" id="hist">
    <table class="data">
      <thead><tr><th>{{ __('ui.col.when') }}</th><th>{{ __('ui.col.event') }}</th><th>{{ __('ui.col.title') }}</th><th>{{ __('ui.col.quality') }}</th></tr></thead>
      <tbody>
      @foreach ($history['items'] as $h)
        <tr data-text="{{ mb_strtolower($h['title'].' '.$h['subtitle'].' '.$h['source']) }}">
          <td class="small" style="white-space:nowrap" title="{{ $h['date'] }}">{{ Format::ago($h['date']) }}</td>
          <td><span class="badge {{ str_contains(strtolower($h['event']), 'fail') ? 'status-failed' : (str_contains(strtolower($h['event']), 'import') ? 'status-done' : 'status-queued') }}">{{ Format::label('ui.event', $h['event']) }}</span></td>
          <td><x-type :type="$h['type']" /> <span class="strong">{{ $h['title'] }}</span>
            <span class="sub" title="{{ $h['source'] }}">{{ $h['subtitle'] ?: $h['source'] }} · {{ $h['instance'] }}</span></td>
          <td class="small">{{ $h['quality'] }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @endif
@endsection
