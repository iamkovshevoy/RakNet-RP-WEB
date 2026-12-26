<?php

namespace App\Http\Controllers\Cabinet;

use App\Support\Cached;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The best players, without administrators */
class TopController
{
    /** Players in a list */
    private const COUNT = 20;

    /** By the cash of the character */
    public function rich(): View
    {
        return view('cabinet.top-rich', ['members' => $this->best('Cash')]);
    }

    /** By the level of the character */
    public function level(): View
    {
        return view('cabinet.top-level', ['members' => $this->best('Level')]);
    }

    /** The column is chosen in the code and never comes from the address */
    private function best(string $column)
    {
        return Cached::rows("top.{$column}", fn () => DB::table('members')->where($column, '>', 0)->where('Admin', 0)
            ->orderByDesc($column)->orderBy('member_id')->limit(self::COUNT)
            ->select(['member_id', 'name', 'Char', 'Online', $column])
            ->selectSub(DB::table('smember_log')->selectRaw('MAX(`time`)')->whereColumn('userid', 'members.member_id'), 'last_login')->get());
    }
}
