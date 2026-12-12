@extends('layouts.app')
@use('App\Services\Support\Format')
@section('title', __('ui.nav.library'))
@section('content')
  <div class="page-head">
    <div><h1>{{ __('ui.nav.library') }}</h1>
      <p class="muted">{{ __('ui.library.lead', ['n' => $total, 'size' => Format::bytes($size)]) }}</p></div>
    @if (count($types) > 1)
      <div class="seg">
        @foreach ($types as $t)
          <a href="{{ route('library', ['type' => $t]) }}" class="{{ $t === $type ? 'on' : '' }}">{{ config("arr.types.$t.label") }}</a>
        @endforeach
      </div>
    @endif
  </div>
  <x-errors :list="$errors_lib" />
  @if (! $type)
    <div class="card empty-state">{{ __('ui.library.none') }} <a href="{{ route('instances.create') }}">{{ __('ui.inst.add') }}</a></div>
  @else
  <form class="filters" method="GET">
    <input type="hidden" name="type" value="{{ $type }}">
    <input type="search" name="q" class="search" value="{{ $q }}" placeholder="{{ __('ui.filter') }}">
    <select name="filter" style="width:auto" onchange="this.form.submit()">
      @foreach (['all', 'missing', 'unmonitored'] as $f)
        <option value="{{ $f }}" @selected($filter === $f)>{{ __('ui.library.f_'.$f) }}</option>
      @endforeach
    </select>
    <button>{{ __('ui.apply') }}</button>
  </form>
  @if ($items->isEmpty())
    <div class="card empty-state">{{ __('ui.library.empty') }}</div>
  @else
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>{{ __('ui.col.title') }}</th><th>{{ __('ui.col.status') }}</th><th>{{ __('ui.col.files') }}</th><th class="num">{{ __('ui.col.size') }}</th></tr></thead>
      <tbody>
      @foreach ($items->take(1000) as $i)
        @php($pct = $i['total'] ? round(100 * $i['have'] / $i['total']) : 0)
        <tr>
          <td><span class="strong">{{ $i['title'] }}</span> @if ($i['year'])<span class="muted small">({{ $i['year'] }})</span>@endif
            <span class="sub">{{ $i['instance'] }}</span></td>
          <td>@if ($i['monitored'])<span class="chip accent">{{ __('ui.library.monitored') }}</span>@else<span class="chip">{{ __('ui.library.unmonitored') }}</span>@endif
            @if ($i['status'])<span class="sub">{{ $i['status'] }}</span>@endif</td>
          <td style="min-width:9rem"><x-bar :value="$pct" :tone="$i['monitored'] && $pct < 100 ? 'warn' : ''" /><span class="sub">{{ $i['have'] }} / {{ $i['total'] }}</span></td>
          <td class="num">{{ Format::bytes($i['size']) }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @if ($items->count() > 1000)<p class="muted small">{{ __('ui.library.capped', ['n' => $items->count()]) }}</p>@endif
  @endif
  @endif
@endsection
