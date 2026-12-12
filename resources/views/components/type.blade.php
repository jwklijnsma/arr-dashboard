@props(['type'])
<span class="type-chip type-{{ $type }}">{{ config("arr.types.$type.label", $type) }}</span>
