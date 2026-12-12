@props(['ok' => false, 'busy' => false])
<span class="dot {{ $busy ? 'busy' : ($ok ? 'up' : 'down') }}" aria-hidden="true"></span>
