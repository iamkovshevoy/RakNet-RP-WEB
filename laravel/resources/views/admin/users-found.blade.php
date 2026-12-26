{{-- Rows of the search in admin/users. Only a part of the page. --}}
@foreach($members as $member)
	<tr>
		<td><a href="{{ route('users.show', $member->member_id) }}" target="_blank">{{ $member->name }}</a></td>
		<td>{{ $member->member_id }}</td>
		<td>{{ $member->Level }}</td>
	</tr>
@endforeach
