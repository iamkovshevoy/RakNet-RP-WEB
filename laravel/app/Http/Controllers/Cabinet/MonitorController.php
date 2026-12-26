<?php

namespace App\Http\Controllers\Cabinet;

use App\Services\WorldMap;
use App\Support\Cached;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MonitorController
{
    /** Address of the page => section of the map. The spelling is the one of the old site. */
    public const MAPS = ['fuel' => 'azs', 'bussines' => 'biz', 'house' => 'house'];

    public function online(): View
    {
        return view('cabinet.online', ['members' => Cached::rows('online', fn () => DB::table('members')->where('Online', 1)->orderBy('name')
            ->get(['member_id', 'name', 'Level', 'Char', 'Job', 'Member', 'Rank']))]);
    }

    public function map(string $page): View
    {
        $section = self::MAPS[$page];

        return view('cabinet.map', ['title' => WorldMap::TITLES[$section], 'section' => $section]);
    }
}
