{{-- The main font is asked for together with the styles: the text does not wait for it and does not change its look before the eyes --}}
@foreach(['cyrillic', 'latin'] as $letters)
	<link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset("node_modules/@fontsource/open-sans/files/open-sans-{$letters}-400-normal.woff2") }}">
@endforeach
