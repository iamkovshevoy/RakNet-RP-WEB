{{-- The request of the letter for the reset of the security code --}}
<x-cabinet.page :title="$title">
	<x-alert type="info">На почту аккаунта придёт ссылка. После перехода по ней старый код перестанет работать, а новый придёт следующим письмом.</x-alert>
	<form action="{{ route('cabinet.forgot') }}" method="POST">
		@csrf
		<button type="submit" class="btn btn-primary">Отправить письмо</button>
	</form>
</x-cabinet.page>
