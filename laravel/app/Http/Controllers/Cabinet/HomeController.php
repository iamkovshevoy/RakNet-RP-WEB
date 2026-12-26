<?php

namespace App\Http\Controllers\Cabinet;

use App\Services\ForumTopics;
use App\Support\Cached;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** The main page: the latest topics of the forum and who is in the game */
class HomeController
{
    /** Topics of the forum on the main page */
    private const TOPICS = 8;

    /** Column of the query below => title */
    private const COUNTS = [
        'total' => 'Игроков онлайн',
        'bus' => 'Водителей автобуса',
        'trucker' => 'Дальнобойщиков',
        'mechanic' => 'Механиков',
        'taxi' => 'Таксистов',
        'farmer' => 'Фермеров',
    ];

    public function __invoke(ForumTopics $topics): View
    {
        $counts = Cached::rows('online.counts', fn () => DB::table('members')->where('Online', 1)
            ->selectRaw('COUNT(*) AS `total`, SUM(`Job` = 1) AS `bus`, SUM(`Job` = 4) AS `trucker`, SUM(`Job` = 3) AS `mechanic`, SUM(`Job` = 2) AS `taxi`, SUM(`Job` >= 50) AS `farmer`')->get())->first();

        return view('cabinet.home', [
            'topics' => $topics->latest(self::TOPICS),
            'counts' => array_map(fn (string $column, string $title) => [$title, (int) $counts->$column], array_keys(self::COUNTS), self::COUNTS),
        ]);
    }
}
