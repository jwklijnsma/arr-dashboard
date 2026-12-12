@extends('layouts.app')
@section('title', __('ui.nav.playing'))
@section('content')
  <div class="page-head"><div><h1>{{ __('ui.nav.playing') }}</h1><p class="muted">{{ __('ui.playing.lead') }}</p></div></div>
  <div data-refresh="{{ route('playing', ['partial' => 1]) }}" data-every="{{ config('arr.refresh') }}">
    @include('partials.playing')
  </div>
@endsection
