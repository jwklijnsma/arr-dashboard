@extends('layouts.app')
@section('title', __('ui.nav.calendar'))
@section('content')
  @php($c = $calendar)
  <div class="page-head">
    <div><h1>{{ __('ui.nav.calendar') }}</h1>
      <p class="muted">{{ $c['start']->locale(app()->getLocale())->isoFormat('D MMM') }} – {{ $c['end']->copy()->subDay()->locale(app()->getLocale())->isoFormat('D MMM YYYY') }}</p></div>
    <div class="seg">
      <a href="{{ route('calendar', ['start' => $c['start']->copy()->subDays(config('arr.calendar_days'))->toDateString()]) }}">←</a>
      <a href="{{ route('calendar') }}" class="{{ $c['start']->isToday() ? 'on' : '' }}">{{ __('ui.cal.today') }}</a>
      <a href="{{ route('calendar', ['start' => $c['end']->toDateString()]) }}">→</a>
    </div>
  </div>
  <x-errors :list="$c['errors']" />
  @include('partials.days', ['days' => $c['days']])
@endsection
