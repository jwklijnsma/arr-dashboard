@extends('layouts.app')
@section('title', __('ui.nav.queue'))
@section('content')
  <div class="page-head">
    <div><h1>{{ __('ui.nav.queue') }}</h1><p class="muted">{{ __('ui.queue.lead') }}</p></div>
    <div class="head-actions"><a href="{{ route('queue', ['fresh' => 1]) }}"><button>{{ __('ui.refresh') }}</button></a></div>
  </div>
  <div data-refresh="{{ route('queue', ['partial' => 1]) }}" data-every="{{ config('arr.refresh') }}">
    @include('partials.queue-table')
  </div>
@endsection
