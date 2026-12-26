{{-- How well the character handles weapons --}}
<h4>
	<table class="table">
		<tr><td>Владение оружием</td><td></td></tr>
		@foreach(['Deagle' => 'S_DesertEagle', 'ShotGun' => 'S_ShotGun', 'MP5' => 'S_MP5', 'AK47' => 'S_AK47', 'M4A1' => 'S_M4'] as $name => $column)
			<tr><td>{{ $name }}:</td><td>{{ $member->$column }}%</td></tr>
		@endforeach
	</table>
</h4>
