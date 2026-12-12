@extends('layouts.app')
@use('App\Services\Support\Format')
@section('title', __('ui.nav.overview'))
@section('content')
  <div class="page-head"><div><h1>{{ __('ui.nav.overview') }}</h1><p class="muted">{{ __('ui.dash.lead') }}</p></div></div>

  @if (! $hasInstances)
    <div class="card empty-state">
      <p class="strong">{{ __('ui.dash.welcome') }}</p>
      <p>{{ __('ui.dash.welcome_lead') }}</p>
      <a href="{{ route('instances.create') }}"><button class="primary">{{ __('ui.inst.add') }}</button></a>
    </div>
  @else
  @php
    $up = $status->where('up', true)->count();
    $downloading = collect($queue['items'])->where('status', 'downloading')->count();
    $week = collect($calendar['days'])->flatten(1)->count();
    $warnings = collect($health['items'])->whereIn('type', ['warning', 'error'])->count();
  @endphp
  <div class="stats">
    <a class="card" href="{{ route('queue') }}" style="color:inherit"><div class="stat-label">{{ __('ui.dash.queue') }}</div>
      <div class="stat-n">{{ count($queue['items']) }}</div><div class="small muted">{{ trans_choice('ui.dash.downloading', $downloading, ['n' => $downloading]) }}</div></a>
    <a class="card" href="{{ route('calendar') }}" style="color:inherit"><div class="stat-label">{{ __('ui.dash.week') }}</div>
      <div class="stat-n">{{ $week }}</div><div class="small muted">{{ __('ui.dash.next7') }}</div></a>
    <a class="card" href="{{ route('library', ['filter' => 'missing']) }}" style="color:inherit"><div class="stat-label">{{ __('ui.dash.missing') }}</div>
      <div class="stat-n">{{ $missing['total'] }}</div><div class="small muted">{{ __('ui.dash.monitored') }}</div></a>
    <a class="card" href="{{ route('playing') }}" style="color:inherit"><div class="stat-label">{{ __('ui.dash.playing') }}</div>
      <div class="stat-n">{{ count($playing['items']) }}</div><div class="small muted">{{ __('ui.dash.streams') }}</div></a>
    <a class="card" href="{{ route('instances.index') }}" style="color:inherit"><div class="stat-label">{{ __('ui.dash.up') }}</div>
      <div class="stat-n">{{ $up }}</div><div class="small muted">{{ __('ui.dash.of', ['n' => $status->count()]) }}</div></a>
  </div>

  <x-errors :list="$errors_all" />

  @if ($warnings)
    <div class="section-head"><h2>{{ __('ui.dash.health') }}</h2></div>
    <div class="card list">
      @foreach (collect($health['items'])->whereIn('type', ['warning', 'error']) as $h)
        <div class="list-row"><span class="sevlabel {{ $h['type'] === 'error' ? 'fg-critical' : 'fg-medium' }}"><span class="sq {{ $h['type'] === 'error' ? 'bg-critical' : 'bg-medium' }}"></span>{{ $h['instance'] }}</span>
          <span class="grow" title="{{ $h['message'] }}">{{ $h['message'] }}</span></div>
      @endforeach
    </div>
  @endif

  <div class="two">
    <div>
      <div class="section-head"><h2>{{ __('ui.nav.queue') }}</h2><a class="small" href="{{ route('queue') }}">{{ __('ui.all') }} →</a></div>
      <div class="card list">
        @forelse (array_slice($queue['items'], 0, 6) as $q)
          <div class="list-row"><x-type :type="$q['type']" />
            <span class="grow"><span class="strong">{{ $q['title'] }}</span> <span class="muted small">{{ $q['subtitle'] }}</span></span>
            <span style="width:6rem"><x-bar :value="$q['progress']" /></span>
            <span class="small muted mono" style="width:4.5rem;text-align:right">{{ Format::timeleft($q['timeleft']) }}</span></div>
        @empty
          <div class="empty-state">{{ __('ui.queue.empty') }}</div>
        @endforelse
      </div>
    </div>
    <div>
      <div class="section-head"><h2>{{ __('ui.dash.upcoming') }}</h2><a class="small" href="{{ route('calendar') }}">{{ __('ui.all') }} →</a></div>
      <div class="card list">
        @forelse (collect($calendar['days'])->flatten(1)->take(8) as $i)
          <div class="list-row"><span class="small muted" style="width:5.5rem">{{ $i['date']->locale(app()->getLocale())->isoFormat('ddd D MMM') }}</span>
            <x-type :type="$i['type']" />
            <span class="grow"><span class="strong">{{ $i['title'] }}</span> <span class="muted small">{{ $i['subtitle'] }}</span></span></div>
        @empty
          <div class="empty-state">{{ __('ui.cal.empty') }}</div>
        @endforelse
      </div>
    </div>
  </div>

  @if (count($playing['items']))
    <div class="section-head"><h2>{{ __('ui.nav.playing') }}</h2><a class="small" href="{{ route('playing') }}">{{ __('ui.all') }} →</a></div>
    @include('partials.playing')
  @endif
  @endif
@endsection
