@php
  $nav = [
      ['dashboard', 'ui.nav.overview'],
      ['queue', 'ui.nav.queue'],
      ['calendar', 'ui.nav.calendar'],
      ['history', 'ui.nav.history'],
      ['library', 'ui.nav.library'],
      ['search', 'ui.nav.search'],
      ['playing', 'ui.nav.playing'],
  ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title') · arr-dashboard</title>
  <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ config('arr.version') }}">
  <script src="{{ asset('js/app.js') }}?v={{ config('arr.version') }}" defer></script>
</head>
<body>
<div class="shell">
  <header class="topbar">
    <a class="brand" href="{{ route('dashboard') }}">
      <x-logo />
      <span class="brand-name">arr-dashboard</span>
      <span class="mono muted version">{{ config('arr.version') }}</span>
    </a>
    <div class="spacer"></div>
    <div class="pills">
      @foreach ($statuses as $s)
        <span class="pill" title="{{ $s['up'] ? config('arr.types.'.$s['type'].'.label').' '.$s['version'] : $s['error'] }}">
          <x-dot :ok="$s['up']" /> {{ $s['name'] }}
          <span class="muted">· {{ $s['up'] ? 'v'.$s['version'] : __('ui.top.down') }}</span>
        </span>
      @endforeach
      <select class="pill" data-lang="{{ url('/lang/__') }}" aria-label="{{ __('ui.nav.language') }}">
        @foreach (config('arr.languages') as $code => $name)
          <option value="{{ $code }}" @selected(app()->getLocale() === $code)>{{ strtoupper($code) }} · {{ $name }}</option>
        @endforeach
      </select>
      <form method="POST" action="{{ route('logout') }}" class="inline">
        @csrf
        <button class="pill ghost" title="{{ auth()->user()->name }}">{{ __('ui.nav.signout') }}</button>
      </form>
    </div>
  </header>
  <div class="body">
    <nav class="sidebar" aria-label="{{ __('ui.nav.main') }}">
      @foreach ($nav as [$route, $label])
        <a class="side-item top {{ request()->routeIs($route) ? 'on' : '' }}" href="{{ route($route) }}">{{ __($label) }}</a>
      @endforeach
      <span class="side-head">{{ __('ui.nav.instances') }}</span>
      @forelse ($statuses as $s)
        <a class="side-item" href="{{ route('instances.edit', $s['id']) }}" title="{{ $s['error'] }}">
          <span class="side-title"><x-dot :ok="$s['up']" /> {{ $s['name'] }}</span>
          <span class="side-sub">{{ config('arr.types.'.$s['type'].'.label') }} · {{ $s['up'] ? 'v'.$s['version'] : __('ui.top.down') }}</span>
        </a>
      @empty
        <span class="side-sub" style="padding: 0 0.75rem">{{ __('ui.inst.none') }}</span>
      @endforelse
      <a class="side-item top {{ request()->routeIs('instances.*') ? 'on' : '' }}" href="{{ route('instances.index') }}">{{ __('ui.nav.manage') }}</a>
    </nav>
    <main>
      <div class="page">
        @if (session('ok'))
          <div class="flash">{{ session('ok') }}</div>
        @endif
        @if ($errors->any())
          @foreach ($errors->all() as $e)<div class="alert error">{{ $e }}</div>@endforeach
        @endif
        @yield('content')
      </div>
    </main>
  </div>
</div>
</body>
</html>
