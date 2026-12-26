<?php

namespace App\Http\Controllers\Admin;

use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The main page: administrators, leaders of the factions and the number of players in the game */
class HomeController
{
    public function __invoke(): View
    {
        return view('admin.home', [
            'admins' => $this->staff()->where('Admin', '>', 0)->orderByDesc('Admin')->orderBy('member_id')->get(),
            'leaders' => $this->staff()->where('Leader', '>', 0)->where('Admin', 0)->orderBy('member_id')->get(),
            'online' => Member::where('Online', 1)->count(),
        ]);
    }

    /** Columns of both lists and the time of the last login to the game */
    private function staff(): Builder
    {
        return Member::with('group')
            ->select(['member_id', 'members_display_name', 'member_group_id', 'Admin', 'Leader', 'date', 'Online'])
            ->selectSub(DB::table('smember_log')->selectRaw('MAX(`time`)')->whereColumn('userid', 'members.member_id'), 'last_login');
    }
}
