@extends('layouts.app')
@use('App\Services\Support\Format')
@section('title', __('ui.nav.search'))
@section('content')
  <div class="page-head"><div><h1>{{ __('ui.nav.search') }}</h1><p class="muted">{{ __('ui.search.lead') }}</p></div></div>
  @if (! $hasIndexer)
    <div class="card empty-state">{{ __('ui.search.no_prowlarr') }} <a href="{{ route('instances.create', ['type' => 'prowlarr']) }}">{{ __('ui.inst.add') }}</a></div>
  @else
  <form class="filters" method="GET">
    <input type="search" name="q" class="search" value="{{ $q }}" placeholder="{{ __('ui.search.placeholder') }}" autofocus>
    <select name="kind" style="width:auto">
      @foreach (['search', 'tvsearch', 'movie', 'music', 'book'] as $k)
        <option value="{{ $k }}" @selected($kind === $k)>{{ __('ui.search.k_'.$k) }}</option>
      @endforeach
    </select>
    <button class="primary">{{ __('ui.nav.search') }}</button>
  </form>
  <x-errors :list="$errors_search" />
  @if ($q !== '' && ! count($results))
    <div class="card empty-state">{{ __('ui.search.empty') }}</div>
  @elseif (count($results))
  <p class="muted small">{{ __('ui.search.count', ['n' => count($results)]) }}</p>
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>{{ __('ui.col.title') }}</th><th>{{ __('ui.col.indexer') }}</th><th class="num">{{ __('ui.col.size') }}</th>
        <th class="num">{{ __('ui.col.peers') }}</th><th class="num">{{ __('ui.col.age') }}</th><th></th></tr></thead>
      <tbody>
      @foreach ($results as $r)
        <tr>
          <td><span class="strong" style="word-break:break-word">{{ $r['title'] }}</span>
            <span class="sub">{{ $r['categories'] }} · {{ $r['protocol'] }}@if ($r['info_url']) · <a href="{{ $r['info_url'] }}" target="_blank" rel="noopener noreferrer">info</a>@endif</span></td>
          <td class="small">{{ $r['indexer'] }}</td>
          <td class="num">{{ Format::bytes($r['size']) }}</td>
          <td class="num small">@if (! is_null($r['seeders'])){{ $r['seeders'] }} / {{ $r['leechers'] ?? 0 }}@else — @endif</td>
          <td class="num small">{{ Format::ago($r['age']) }}</td>
          <td class="num">
            <form method="POST" action="{{ route('search.grab', $r['instance_id']) }}" class="inline">
              @csrf
              <input type="hidden" name="guid" value="{{ $r['guid'] }}">
              <input type="hidden" name="indexer_id" value="{{ $r['indexer_id'] }}">
              <input type="hidden" name="title" value="{{ \Illuminate\Support\Str::limit($r['title'], 120) }}">
              <button class="small">{{ __('ui.search.grab') }}</button>
            </form>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @endif
  @endif
@endsection
