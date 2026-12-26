<?php

namespace App\Http\Controllers\Admin;

use App\Models\Ban;
use App\Services\PanelAuth;
use App\Support\Text;
use Illuminate\View\View;

class BanController
{
    // The whole history does not fit into the memory of the browser, so it is given by parts
    private const ON_PAGE = 500;

    public function my(PanelAuth $auth): View
    {
        return view('admin.bans-my', ['bans' => Ban::with('player')->where('aid', $auth->admin()->member_id)->orderByDesc('id')->get()]);
    }

    public function all(string $nick = '', int $page = 1): View
    {
        if (! preg_match('/^[a-z0-9_]{3,24}$/iD', $nick)) {
            $nick = '';
        }
        $page = min(max(1, $page), 1000000);
        $bans = Ban::with(['player', 'admin'])
            ->when($nick !== '', fn ($query) => $query->whereHas('player', fn ($player) => $player->where('members_l_username', 'like', Text::mask(strtolower($nick)))))
            ->orderByDesc('id')->offset(($page - 1) * self::ON_PAGE)->limit(self::ON_PAGE + 1)->get();

        return view('admin.bans-all', [
            'bans' => $bans->take(self::ON_PAGE),
            'nick' => $nick,
            'newer' => $page > 1 ? $page - 1 : null,
            'older' => $bans->count() > self::ON_PAGE ? $page + 1 : null,
        ]);
    }
}
