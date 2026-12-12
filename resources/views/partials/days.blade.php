@if (! count($days))
  <div class="card empty-state">{{ __('ui.cal.empty') }}</div>
@else
<div class="days">
  @foreach ($days as $date => $items)
    @php($d = \Illuminate\Support\Carbon::parse($date)->locale(app()->getLocale()))
    <section class="fgroup day {{ $d->isToday() ? 'today' : '' }}">
      <header><span class="strong">{{ $d->isoFormat('dddd D MMMM') }}</span>
        <span class="muted small">{{ $d->isToday() ? __('ui.cal.today') : ($d->isTomorrow() ? __('ui.cal.tomorrow') : '') }} · {{ count($items) }}</span></header>
      @foreach ($items as $i)
        <div class="day-row">
          <span class="mono small muted">{{ $i['type'] === 'sonarr' ? $i['date']->copy()->setTimezone(config('app.timezone'))->format('H:i') : '' }}</span>
          <span><x-type :type="$i['type']" /></span>
          <span class="grow"><span class="strong">{{ $i['title'] }}</span> <span class="muted small">{{ $i['subtitle'] }}</span></span>
          <span>@if ($i['has_file'])<span class="badge status-done">{{ __('ui.cal.downloaded') }}</span>@endif</span>
        </div>
      @endforeach
    </section>
  @endforeach
</div>
@endif
