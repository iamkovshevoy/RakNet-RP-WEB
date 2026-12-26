{{-- The main page: pictures, topics of the forum and who is in the game --}}
@php($assets = asset('template/cabinet'))
<x-cabinet.page title="Главная">
	<div id="slides" class="carousel fade" data-ride="carousel" data-interval="3000">
		<div class="carousel-inner">
			@for($i = 1; $i <= 8; $i++)
				<div class="item @if($i === 1) active @endif"><img src="{{ $assets }}/img/slide/{{ $i }}.webp" width="1100" height="500" alt=""></div>
			@endfor
		</div>
	</div>
	<hr>
	<div class="row">
		<div class="col-xs-12 col-md-4 col-md-push-8">
			<div class="home-buttons">
				<a href="{{ route('cabinet.start') }}" class="btn btn-lg btn-success btn-block">Начать игру</a>
				<a href="{{ route('cabinet.pay') }}" class="btn btn-lg btn-success btn-block">Пополнить счёт</a>
				<a href="{{ route('cabinet.online') }}" class="btn btn-lg btn-success btn-block">Подробный мониторинг</a>
			</div>
			<div class="home-block">
				<h3 class="home-title">Сейчас в игре</h3>
				<table class="table">
					<tbody>
						@foreach($counts as [$name, $count])
							<tr><td>{{ $name }}</td><td class="text-right"><span class="label bg-color-green">{{ $count }}</span></td></tr>
						@endforeach
					</tbody>
				</table>
			</div>
		</div>
		<div class="col-xs-12 col-md-8 col-md-pull-4">
			<div class="home-block">
				<h3 class="home-title">Последние темы форума</h3>
				<table class="table table-hover home-topics">
					<tbody>
						@forelse($topics as $topic)
							<tr>
								{{-- The forum keeps titles already encoded --}}
								<td><a href="{{ config('raknet.forum_url') }}/index.php?showtopic={{ $topic->tid }}">{!! e($topic->title, false) !!}</a></td>
								<td class="home-count"><i class="fa fa-comments"></i> {{ $topic->posts }}</td>
								<td class="home-date">{{ date('d.m.Y H:i', $topic->last_post) }}</td>
							</tr>
						@empty
							<tr><td>На форуме пока нет тем.</td></tr>
						@endforelse
					</tbody>
				</table>
				<a href="{{ config('raknet.forum_url') }}/" class="btn btn-default">Перейти на форум</a>
			</div>
			<div class="home-block" id="vk_box" data-group="{{ config('raknet.vk_group') }}"></div>
		</div>
	</div>
</x-cabinet.page>
