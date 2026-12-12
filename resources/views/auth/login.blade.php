@extends('layouts.guest')
@section('title', __('ui.auth.title'))
@section('content')
  <p class="muted">{{ __('ui.auth.lead') }}</p>
  @foreach ($errors->all() as $e)<div class="alert error">{{ $e }}</div>@endforeach
  @if ($oidc)
    <p><a href="{{ route('oidc.redirect') }}"><button type="button" class="primary wide">{{ __('ui.auth.sso') }}</button></a></p>
  @endif
  @if ($local)
    @if ($oidc)<p class="muted small" style="text-align:center">{{ __('ui.auth.or') }}</p>@endif
    <form method="POST" action="{{ route('login.attempt') }}">
      @csrf
      <label>{{ __('ui.auth.username') }}<input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus></label>
      <label>{{ __('ui.auth.password') }}<input type="password" name="password" autocomplete="current-password" required></label>
      <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('ui.auth.remember') }}</label>
      <button class="{{ $oidc ? '' : 'primary' }} wide">{{ __('ui.auth.signin') }}</button>
    </form>
  @endif
@endsection
