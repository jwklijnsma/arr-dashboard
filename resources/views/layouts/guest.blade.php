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
<div class="login">
  <div class="panel">
    <div class="brand big"><x-logo :size="38" /> arr-dashboard</div>
    @yield('content')
    <p class="small muted" style="margin-top: 1.4rem; display: flex; gap: 0.6rem; flex-wrap: wrap">
      @foreach (config('arr.languages') as $code => $name)
        <a href="{{ route('lang', $code) }}" @class(['strong' => app()->getLocale() === $code])>{{ $name }}</a>
      @endforeach
    </p>
  </div>
</div>
</body>
</html>
