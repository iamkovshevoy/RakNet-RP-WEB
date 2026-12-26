<?php

namespace App\Http\Controllers\Cabinet;

use App\Support\Cached;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TopController
{
    private const COUNT = 20;

    public function rich(): View
    {
        return view('cabinet.top-rich', ['members' => $this->best('Cash')]);
    }

    public function level(): View
    {
        return view('cabinet.top-level', ['members' => $this->best('Level')]);
    }

    private function best(string $column)
    {
        return Cached::rows("top.{$column}", fn () => DB::table('members')->where($column, '>', 0)->where('Admin', 0)
            ->orderByDesc($column)->orderBy('member_id')->limit(self::COUNT)
            ->select(['member_id', 'name', 'Char', 'Online', $column])
            ->selectSub(DB::table('smember_log')->selectRaw('MAX(`time`)')->whereColumn('userid', 'members.member_id'), 'last_login')->get());
    }
}
