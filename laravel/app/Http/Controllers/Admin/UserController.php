<?php

namespace App\Http\Controllers\Admin;

use App\Models\House;
use App\Models\Member;
use App\Models\PlayerVehicle;
use App\Services\Journal;
use App\Services\PanelAuth;
use App\Support\Text;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The search of players and the card of a player */
class UserController
{
    /** The most rows that one search shows */
    private const SEARCH_LIMIT = 300;

    /** An empty form, the results are loaded by a script */
    public function index(): View
    {
        return view('admin.users');
    }

    /** By a part of the nick, by the number, or by parts of both */
    public function search(Request $request): View
    {
        $name = $request->input('name');
        $number = $request->input('userid');
        $name = is_string($name) ? trim($name) : '';
        $number = is_string($number) ? trim($number) : '';

        $query = Member::select(['member_id', 'name', 'Level'])->orderBy('name')->limit(self::SEARCH_LIMIT);
        if (! Text::fitsGame($name.$number) || $name.$number === '') {
            $members = collect();
        } elseif ($name === '') {
            $members = $query->where('member_id', (int) $number)->get();
        } else {
            $members = $query->where('members_l_username', 'like', Text::mask(strtolower($name)))->where('member_id', 'like', Text::mask($number))->get();
        }

        return view('admin.users-found', ['members' => $members]);
    }

    /** The card shows private data, so every view is written to the journal */
    public function show(int $id, PanelAuth $auth, Journal $journal): View
    {
        $admin = $auth->admin();
        $journal->add($admin, 'panel_view', "{$admin->name} открыл профиль аккаунта № {$id}");
        $member = Member::find($id);

        return view('admin.user', [
            'member' => $member,
            'inventory' => $member?->inventory() ?? [],
            'house' => $member ? House::where('Owned', $id)->orderBy('ID')->first(['ID', 'hCash']) : null,
            'vehicles' => $member ? PlayerVehicle::where('Owned', $id)->orderBy('ID')->get(['ID', 'Model', 'Probeg', 'vColor1', 'vColor2', 'vDate']) : collect(),
        ]);
    }
}
