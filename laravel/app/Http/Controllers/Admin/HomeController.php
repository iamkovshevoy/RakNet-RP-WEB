<?php

namespace App\Http\Controllers\Admin;

use App\Models\Member;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The main page: administrators, leaders of the factions and the number of players in the game */
class HomeController
{
    public function __invoke(): View
    {
        // None of these columns has an index, so everything is taken by one pass over the table of the accounts
        $members = Member::with('group')->where('Admin', '>', 0)->orWhere('Leader', '>', 0)->orWhere('Online', 1)->orderBy('member_id')
            ->select(['member_id', 'members_display_name', 'member_group_id', 'Admin', 'Leader', 'date', 'Online'])
            ->selectSub(DB::table('smember_log')->selectRaw('MAX(`time`)')->whereColumn('userid', 'members.member_id'), 'last_login')->get();

        return view('admin.home', [
            'admins' => $members->where('Admin', '>', 0)->sortByDesc('Admin'),
            'leaders' => $members->where('Leader', '>', 0)->where('Admin', 0),
            'online' => $members->where('Online', 1)->count(),
        ]);
    }
}
