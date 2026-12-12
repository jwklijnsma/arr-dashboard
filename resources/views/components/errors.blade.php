@props(['list' => []])
@foreach ($list as $err)
  <div class="alert warn">{{ $err }}</div>
@endforeach
