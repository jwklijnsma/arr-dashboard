@use('App\Services\Support\Format')
<x-errors :list="$queue['errors']" />
@if (! count($queue['items']))
  <div class="card empty-state">{{ __('ui.queue.empty') }}</div>
@else
<div class="table-wrap">
  <table class="data">
    <thead><tr>
      <th>{{ __('ui.col.title') }}</th><th>{{ __('ui.col.status') }}</th><th>{{ __('ui.col.progress') }}</th>
      <th class="num">{{ __('ui.col.size') }}</th><th class="num">{{ __('ui.col.eta') }}</th><th>{{ __('ui.col.client') }}</th><th></th>
    </tr></thead>
    <tbody>
    @foreach ($queue['items'] as $q)
      @php($tone = $q['health'] === 'warning' ? 'warn' : ($q['health'] === 'error' || $q['error'] ? 'bad' : ''))
      <tr>
        <td>
          <x-type :type="$q['type']" /> <span class="strong">{{ $q['title'] }}</span>
          <span class="sub" title="{{ $q['release'] }}">{{ $q['subtitle'] ?: $q['release'] }}@if($q['quality']) · {{ $q['quality'] }}@endif · {{ $q['instance'] }}</span>
          @foreach (array_slice($q['messages'], 0, 2) as $m)<span class="sub fg-medium">{{ $m }}</span>@endforeach
          @if ($q['error'])<span class="sub fg-critical">{{ $q['error'] }}</span>@endif
        </td>
        <td><span class="badge status-{{ in_array($q['status'], ['downloading']) ? 'running' : ($q['status'] === 'completed' ? 'done' : ($tone === 'bad' ? 'failed' : 'queued')) }}">{{ Format::label('ui.status', $q['status']) }}</span>
          @if ($q['state'])<span class="sub">{{ $q['state'] }}</span>@endif</td>
        <td style="min-width:8rem"><x-bar :value="$q['progress']" :tone="$tone" /><span class="sub">{{ $q['progress'] }}%</span></td>
        <td class="num">{{ Format::bytes($q['size']) }}</td>
        <td class="num">{{ Format::timeleft($q['timeleft']) }}</td>
        <td><span class="small">{{ $q['client'] }}</span><span class="sub">{{ $q['protocol'] }}</span></td>
        <td class="num">
          <form method="POST" action="{{ route('queue.remove', [$q['instance_id'], $q['id']]) }}" class="inline">
            @csrf @method('DELETE')
            <button class="link small" data-confirm="{{ __('ui.queue.confirm_remove') }}">{{ __('ui.queue.remove') }}</button>
            · <button class="link small danger-text" name="blocklist" value="1" data-confirm="{{ __('ui.queue.confirm_block') }}">{{ __('ui.queue.blocklist') }}</button>
          </form>
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
</div>
@endif
