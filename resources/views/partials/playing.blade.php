<x-errors :list="$playing['errors']" />
@if (! count($playing['items']))
  <div class="card empty-state">{{ __('ui.playing.empty') }}</div>
@else
<div class="sessions">
  @foreach ($playing['items'] as $s)
    <div class="card session">
      <div class="meta"><x-type :type="$s['type']" /> <span class="strong">{{ $s['user'] }}</span>
        <span class="spacer"></span>
        <span class="badge {{ $s['paused'] ? 'status-queued' : 'status-running' }}">{{ $s['paused'] ? __('ui.playing.paused') : __('ui.playing.playing') }}</span></div>
      <div class="card-title" style="margin-top:0.4rem">{{ $s['title'] }}</div>
      <div class="muted small">{{ $s['subtitle'] }}</div>
      <x-bar :value="$s['progress']" />
      <div class="muted small" style="margin-top:0.35rem">{{ $s['player'] }} · {{ $s['method'] }} · {{ $s['instance'] }}</div>
    </div>
  @endforeach
</div>
@endif
