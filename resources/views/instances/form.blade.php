@extends('layouts.app')
@section('title', $instance->exists ? $instance->name : __('ui.inst.add'))
@section('content')
  @php($ro = $instance->managed)
  <div class="page-head"><div><h1>{{ $instance->exists ? $instance->name : __('ui.inst.add') }}</h1>
    <p class="muted">{{ $ro ? __('ui.inst.managed') : __('ui.inst.form_lead') }}</p></div></div>
  <form method="POST" action="{{ $instance->exists ? route('instances.update', $instance) : route('instances.store') }}" class="card" style="max-width:44rem">
    @csrf
    @if ($instance->exists) @method('PUT') <input type="hidden" name="id" value="{{ $instance->id }}"> @endif
    <fieldset @disabled($ro) style="border:0;padding:0;margin:0">
    <div class="grid2">
      <label>{{ __('ui.inst.name') }}<input name="name" value="{{ old('name', $instance->name) }}" required maxlength="80"></label>
      <label>{{ __('ui.inst.type') }}
        <select name="type">
          @foreach (config('arr.types') as $key => $t)
            <option value="{{ $key }}" @selected(old('type', $instance->type) === $key)>{{ $t['label'] }}</option>
          @endforeach
        </select></label>
    </div>
    <label>URL <span class="hint">{{ __('ui.inst.url_hint') }}</span>
      <input name="url" type="url" value="{{ old('url', $instance->url) }}" placeholder="http://192.168.1.10:8989" required></label>
    <label>{{ __('ui.inst.key') }} <span class="hint">{{ $instance->exists ? __('ui.inst.key_keep') : __('ui.inst.key_hint') }}</span>
      <input name="api_key" type="password" autocomplete="off" @required(! $instance->exists)></label>
    <div class="grid2">
      <label class="check"><input type="hidden" name="enabled" value="0"><input type="checkbox" name="enabled" value="1" @checked(old('enabled', $instance->enabled))> {{ __('ui.inst.enabled') }}</label>
      <label>{{ __('ui.inst.sort') }}<input name="sort" type="number" min="0" value="{{ old('sort', $instance->sort ?? 0) }}"></label>
    </div>
    </fieldset>
    <div class="form-actions">
      @unless ($ro)<button class="primary">{{ __('ui.save') }}</button>@endunless
      <button formaction="{{ route('instances.test') }}" formnovalidate>{{ __('ui.inst.test') }}</button>
      <a href="{{ route('instances.index') }}">{{ __('ui.cancel') }}</a>
    </div>
  </form>
@endsection
