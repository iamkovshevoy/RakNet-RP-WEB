<?php

namespace App\Http\Controllers\Cabinet;

use App\Models\Member;
use App\Services\Attempts;
use App\Services\CabinetAuth;
use App\Support\Text;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Friends of the player. The forum keeps the list, so it is changed there: the buttons are links to the forum. */
class FriendController
{
    /** The most players that one search shows */
    private const SEARCH_LIMIT = 50;

    /** Searches of one player in a minute */
    private const SEARCHES_PER_MINUTE = 30;

    public function __construct(private CabinetAuth $auth) {}

    /** The list of friends */
    public function index(): View
    {
        $friends = Member::join('profile_friends as f', 'f.friends_friend_id', '=', 'members.member_id')
            ->where('f.friends_member_id', $this->auth->player()->member_id)->orderBy('members.name')
            ->get(['member_id', 'name', 'Char', 'Job', 'Member', 'Rank', 'Pnumber', 'Online']);

        return view('cabinet.friends', ['friends' => $friends, 'key' => $this->auth->player()->forumKey()]);
    }

    /** The answer is shown by a script of the page */
    public function search(Request $request, Attempts $attempts): View
    {
        $player = $this->auth->player();
        $name = $request->input('name');
        $name = is_string($name) ? trim($name) : '';
        if (strlen($name) < Text::SEARCH_LENGTH || ! Text::fitsGame($name)) {
            return view('components.alert', ['type' => 'info', 'slot' => 'Введите не меньше трёх букв ника.']);
        }
        if (! $attempts->take('search', $player->member_id, self::SEARCHES_PER_MINUTE, 60)) {
            return view('components.alert', ['type' => 'danger', 'slot' => 'Слишком много запросов. Подождите минуту.']);
        }

        return view('cabinet.friends-found', [
            'key' => $player->forumKey(),
            'members' => Member::where('members_l_username', 'like', Text::mask(strtolower($name)))->orderBy('name')->limit(self::SEARCH_LIMIT)
                ->get(['member_id', 'name', 'Char', 'Job', 'Member', 'Rank', 'Online']),
        ]);
    }
}
