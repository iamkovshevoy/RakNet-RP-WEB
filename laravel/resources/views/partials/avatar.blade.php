{{-- The picture of the character by the number of the skin. An unknown skin gets the picture 0. --}}
<img alt="image" loading="lazy" class="{{ $class }}" src="{{ asset('template/raknet/img/avatars/'.$member->Char.'.webp') }}" onerror="this.onerror=null;this.src='{{ asset('template/raknet/img/avatars/0.webp') }}'"@isset($size) width="{{ $size }}" height="{{ $size }}"@endisset>
