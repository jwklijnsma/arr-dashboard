@extends('layouts.guest')
@section('title', __('ui.setup.title'))
@section('content')
  <h2 style="margin-top:1rem">{{ __('ui.setup.title') }}</h2>
  <p class="muted">{{ __('ui.setup.lead') }}</p>
  @foreach ($errors->all() as $e)<div class="alert error">{{ $e }}</div>@endforeach
  <form method="POST" action="{{ route('setup.store') }}">
    @csrf
    <label>{{ __('ui.auth.username') }}<input name="username" value="{{ old('username', 'admin') }}" required autofocus></label>
    <label>{{ __('ui.setup.name') }}<input name="name" value="{{ old('name') }}"></label>
    <label>{{ __('ui.auth.password') }} <span class="hint">{{ __('ui.setup.pw_hint') }}</span><input type="password" name="password" autocomplete="new-password" required minlength="10"></label>
    <label>{{ __('ui.setup.pw_again') }}<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
    <button class="primary wide">{{ __('ui.setup.create') }}</button>
  </form>
@endsection
