{{-- Three cells of a table: the job, the faction and the rank as other players see them --}}
@props(['member'])
<td>{{ \App\Support\GameData::job($member->Job) }}</td>
<td>{{ \App\Support\GameData::publicFaction($member->Member) }}</td>
<td>{{ \App\Support\GameData::publicRank($member->Member, $member->Rank) }}</td>
