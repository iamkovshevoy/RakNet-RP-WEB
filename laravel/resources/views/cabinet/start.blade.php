@php
	$img = asset('template/cabinet/img/help');
	$server = config('raknet.game_server');
	// Picture of the page, title of the window, link of the button
	$steps = [
		['sa1', 'Установка GTA', config('raknet.gta_link')],
		['samp1', 'Установка SA:MP', config('raknet.client_link')],
		['sanltd1', 'Установка русификатора', config('raknet.localizer_link')],
		['set1', 'Запуск и настройка', null],
		['video1', 'Видеоинструкция по началу игры', null],
	];
@endphp
<x-cabinet.page title="Начать игру">
	<div class="row">
		@foreach($steps as [$picture, $name])
			<div class="{{ $picture === 'video1' ? 'col-xs-12' : 'col-xs-12 col-sm-6' }}">
				<a href="#{{ $picture }}" data-toggle="modal" class="thumbnail"><img src="{{ $img }}/{{ $picture }}.png" width="100%" alt="{{ $name }}"></a>
			</div>
		@endforeach
	</div>
	@foreach($steps as [$picture, $name, $link])
		<div class="modal fade" id="{{ $picture }}" tabindex="-1" role="dialog" aria-labelledby="{{ $picture }}-title" aria-hidden="true">
			<div class="modal-dialog @if($picture === 'video1') modal-lg @endif">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-label="Закрыть">&times;</button>
						<h4 class="modal-title" id="{{ $picture }}-title">{{ $name }}</h4>
					</div>
					<div class="modal-body">
						@switch($picture)
							@case('sa1')
								<p>Для начала игры вам потребуется Grand Theft Auto: San Andreas версии 1.0 для компьютера.</p>
								@break
							@case('samp1')
								<p class="text-center"><img src="{{ $img }}/samp_logo.png" alt="SA:MP" style="max-width: 100%;"></p>
								<p>Чтобы играть по сети, нужен клиент SA:MP. Скачайте лаунчер open.mp и укажите в нём папку с установленной игрой.</p>
								@break
							@case('sanltd1')
								<p class="text-center"><img src="{{ $img }}/sanltd.png" alt="SanLtd Team" style="max-width: 100%;"></p>
								<p>Скачайте и установите русификатор от SanLtd Team в папку с установленной игрой.</p>
								@break
							@case('set1')
								<ol>
									<li>Запустите лаунчер.</li>
									<li>Укажите желаемый ник в виде Имя_Фамилия, например Eugene_Kovalsky.</li>
									<li>Добавьте сервер по адресу <a href="samp://{{ $server }}">{{ $server }}</a>.</li>
									<li>Выберите его в списке и подключитесь.</li>
									<li>Зарегистрируйтесь в игре. С этим же ником и паролем вы сможете войти в личный кабинет и на форум.</li>
								</ol>
								@break
							@case('video1')
								<div style="position: relative; height: 0; padding-bottom: 56.25%;">
									<iframe id="guide-video" data-src="https://www.youtube-nocookie.com/embed/{{ config('raknet.guide_video') }}" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border: 0;" title="Видеоинструкция" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
								</div>
						@endswitch
					</div>
					<div class="modal-footer">
						@if($link === null)
							<a href="samp://{{ $server }}" class="btn btn-success">Играть</a>
						@elseif($link !== '')
							<a href="{{ $link }}" target="_blank" rel="noopener" class="btn btn-primary">Скачать</a>
						@endif
						<button type="button" class="btn btn-default" data-dismiss="modal">Закрыть</button>
					</div>
				</div>
			</div>
		</div>
	@endforeach
	<x-slot:script>
		<script>
			// The video is loaded when its window opens and stops when the window closes
			$("#video1").on("show.bs.modal", function() { $("#guide-video").attr("src", $("#guide-video").data("src")); })
				.on("hidden.bs.modal", function() { $("#guide-video").removeAttr("src"); });
		</script>
	</x-slot:script>
</x-cabinet.page>
