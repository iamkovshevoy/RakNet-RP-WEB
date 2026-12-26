<?php

namespace App\Http\Controllers\Cabinet;

use App\Models\Member;
use App\Services\Attempts;
use App\Support\Text;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The search of players by a part of the nick, open for guests */
class SearchController
{
    /** The most players that one search shows */
    private const LIMIT = 100;

    /** Searches of one IP in a minute */
    private const PER_MINUTE = 60;

    public function __invoke(Request $request, Attempts $attempts): View
    {
        $name = $request->query('name');
        $name = is_string($name) ? trim($name) : '';
        $members = collect();
        $hint = null;
        if (strlen($name) < Text::SEARCH_LENGTH || ! Text::fitsGame($name)) {
            $hint = ['info', 'Введите не меньше трёх букв ника.'];
        } elseif (! $attempts->take('search_ip', (string) $request->ip(), self::PER_MINUTE, 60)) {
            $hint = ['danger', 'Слишком много запросов. Подождите минуту.'];
        } else {
            $members = Member::with('group')->where('members_l_display_name', 'like', Text::mask(strtolower($name)))->orderBy('name')->limit(self::LIMIT)
                ->get(['member_id', 'members_display_name', 'member_group_id', 'Level', 'Char', 'Job', 'Member', 'Rank']);
        }

        return view('cabinet.search', compact('name', 'members', 'hint'));
    }
}
