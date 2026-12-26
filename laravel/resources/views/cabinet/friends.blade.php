{{-- Friends and the search of new ones --}}
<x-cabinet.page title="Друзья">
	<ul class="nav nav-tabs bordered">
		<li class="nav-item"><a class="nav-link active" href="#book" data-bs-toggle="tab">Телефонная книга</a></li>
		<li class="nav-item"><a class="nav-link" href="#find" data-bs-toggle="tab">Поиск друзей</a></li>
	</ul>
	<div class="tab-content padding-10">
		<div class="tab-pane fade show active" id="book">
			<x-cabinet.table class="data-table" :titles="['', 'Имя игрока', 'Работа', 'Организация', 'Ранг', 'Телефон', 'Статус', 'Действие']">
				@foreach($friends as $member)
					<tr>
						<td>@include('partials.avatar', ['class' => '', 'size' => 35])</td>
						<td><a href="{{ route('cabinet.profile.show', $member->member_id) }}">{{ $member->name }}</a></td>
						<x-cabinet.work :member="$member" />
						<td>{{ $member->Pnumber }}</td>
						<td><x-cabinet.status :online="$member->Online" /></td>
						<td>@include('partials.friend-link', ['action' => 'remove'])</td>
					</tr>
				@endforeach
			</x-cabinet.table>
		</div>
		<div class="tab-pane fade" id="find">
			<form class="search-form" id="friend-search" data-url="{{ route('cabinet.friends.search') }}">
				<input type="text" class="form-control" name="name" maxlength="24" placeholder="Введите имя друга">
				<button type="submit" class="btn btn-success">Поиск</button>
			</form>
			<div id="result"></div>
		</div>
	</div>
</x-cabinet.page>
