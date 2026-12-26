{{-- The picture of the character by the number of the skin. An unknown skin gets the picture 0. --}}
<img alt="image" class="{{ $class }}" src="{{ asset('template/raknet/img/avatars/'.$member->Char.'.png') }}" onerror="this.onerror=null;this.src='{{ asset('template/raknet/img/avatars/0.png') }}'"@isset($size) width="{{ $size }}" height="{{ $size }}"@endisset>
