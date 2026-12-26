{{-- One line of the menu of the cabinet --}}
@props(['href', 'icon', 'class' => '', 'target' => null])
<li class="{{ $class }}">
	<a href="{{ $href }}" @if($target) target="{{ $target }}" rel="noopener" @endif><i class="fa fa-lg fa-fw fa-{{ $icon }}"></i> <span class="menu-item-parent">{{ $slot }}</span></a>
</li>
