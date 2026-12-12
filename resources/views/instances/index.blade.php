@extends('layouts.app')
@section('title', __('ui.nav.manage'))
@section('content')
  <div class="page-head">
    <div><h1>{{ __('ui.nav.manage') }}</h1><p class="muted">{{ __('ui.inst.lead') }}</p></div>
    <div class="head-actions"><a href="{{ route('instances.create') }}"><button class="primary">{{ __('ui.inst.add') }}</button></a></div>
  </div>
  @if ($instances->isEmpty())
    <div class="card empty-state">{{ __('ui.inst.none') }}</div>
  @else
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th>{{ __('ui.inst.name') }}</th><th>{{ __('ui.inst.type') }}</th><th>URL</th><th>{{ __('ui.col.status') }}</th><th></th></tr></thead>
      <tbody>
      @foreach ($instances as $i)
        @php($s = $statuses->firstWhere('id', $i->id))
        <tr>
          <td><span class="strong">{{ $i->name }}</span>
            @if ($i->managed)<span class="chip accent" title="{{ __('ui.inst.managed') }}">{{ __('ui.inst.config') }}</span>@endif</td>
          <td><x-type :type="$i->type" /></td>
          <td class="mono small"><a href="{{ $i->url }}" target="_blank" rel="noopener noreferrer">{{ $i->url }}</a></td>
          <td>
            @if (! $i->enabled)<span class="badge status-cancelled">{{ __('ui.inst.disabled') }}</span>
            @elseif ($s && $s['up'])<span class="badge status-done"><x-dot ok /> v{{ $s['version'] }}</span>
            @else<span class="badge status-failed" title="{{ $s['error'] ?? '' }}"><x-dot /> {{ __('ui.top.down') }}</span>@endif
          </td>
          <td class="num">
            <a href="{{ route('instances.edit', $i) }}">{{ $i->managed ? __('ui.view') : __('ui.edit') }}</a>
            @unless ($i->managed)
              · <form method="POST" action="{{ route('instances.destroy', $i) }}" class="inline">@csrf @method('DELETE')
                <button class="link danger-text" data-confirm="{{ __('ui.inst.confirm_delete', ['name' => $i->name]) }}">{{ __('ui.delete') }}</button></form>
            @endunless
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @endif
@endsection
