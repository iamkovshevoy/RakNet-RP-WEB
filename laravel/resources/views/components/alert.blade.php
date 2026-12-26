{{-- A coloured message. The type is a colour of Bootstrap: success, info, warning or danger. --}}
@props(['type'])
<div class="alert alert-{{ $type }}">{{ $slot }}</div>
