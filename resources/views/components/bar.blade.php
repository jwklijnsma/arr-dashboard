@props(['value' => 0, 'tone' => ''])
<div class="bar {{ $tone }}" role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ max(0, min(100, $value)) }}%"></span></div>
