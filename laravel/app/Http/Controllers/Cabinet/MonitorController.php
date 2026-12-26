<?php

namespace App\Http\Controllers\Cabinet;

use App\Services\WorldMap;
use App\Support\Cached;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Players in the game and the pages with the maps */
class MonitorController
{
    /** Address of the page => section of the map. The spelling is the one of the old site. */
    public const MAPS = ['fuel' => 'azs', 'bussines' => 'biz', 'house' => 'house'];

    /** The list of players who are in the game now */
    public function online(): View
    {
        return view('cabinet.online', ['members' => Cached::rows('online', fn () => DB::table('members')->where('Online', 1)->orderBy('name')
            ->get(['member_id', 'name', 'Level', 'Char', 'Job', 'Member', 'Rank']))]);
    }

    /** The page with the frame, the map itself is given by MapController */
    public function map(string $page): View
    {
        $section = self::MAPS[$page];

        return view('cabinet.map', ['title' => WorldMap::TITLES[$section], 'section' => $section]);
    }
}
