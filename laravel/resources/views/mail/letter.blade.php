{{-- The text of every letter, see App\Mail\Letter --}}
@foreach($lines as $line)
{{ $line }}<br />
@endforeach
@if($link)<a href="{{ $link }}">{{ $link }}</a><br />
@endif
Дата: {{ date('d.m.Y в H:i') }}<br />
IP: {{ $ip }}
