@props(['online'])
<span class="btn {{ $online === 1 ? 'btn-success' : 'btn-danger' }}">{{ $online === 1 ? 'ONLINE' : 'OFFLINE' }}</span>
