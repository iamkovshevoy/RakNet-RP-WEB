{{-- The security code is entered with buttons and not typed. The script is resources/js/shared/keypad.js. --}}
<section>
	<label class="input"><input type="password" name="{{ $name }}" id="code" value="" readonly maxlength="10" autocomplete="off" aria-label="Код безопасности"></label>
</section>
@foreach([[1, 2, 3], [4, 5, 6], [7, 8, 9]] as $digits)
	<div class="row">
		<div class="col-xs-3"></div>
		@foreach($digits as $digit)
			<button type="button" class="col-xs-2 btn btn-lg btn-primary" data-digit="{{ $digit }}">{{ $digit }}</button>
		@endforeach
	</div>
@endforeach
<div class="row">
	<div class="col-xs-3"></div>
	<button type="button" class="col-xs-2 btn btn-lg btn-danger" id="erase" title="Стереть">X</button>
	<button type="button" class="col-xs-2 btn btn-lg btn-primary" data-digit="0">0</button>
	<button type="submit" class="col-xs-2 btn btn-lg btn-success" title="Продолжить"><i class="fa fa-check"></i></button>
</div>
