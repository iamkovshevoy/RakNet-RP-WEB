<?php

namespace App\Http\Controllers\Cabinet;

use App\Models\Member;
use App\Models\Profile;
use App\Services\CabinetAuth;
use App\Support\Cached;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Biographies that the administrators have approved */
class BiographyController
{
    /** The list with the numbers of the likes in the cache */
    private const LIST = 'biographies';

    public function __construct(private CabinetAuth $auth) {}

    /** Biographies of all the players with open profiles */
    public function index(): View
    {
        return view('cabinet.bio-list', ['biographies' => Cached::rows(self::LIST, fn () => DB::table('profile_portal as p')->join('members as m', 'm.member_id', '=', 'p.pp_member_id')
            ->where('p.pp_about_me', '>', '')->where('p.pp_moderators_confirm', Profile::APPROVED)->where('m.profile_setup', '<>', Member::PROFILE_CLOSED)
            ->orderBy('m.member_id')->select(['m.member_id', 'm.name', 'm.Char'])
            ->selectSub(DB::table('likes')->selectRaw('COUNT(*)')->whereColumn('likes.pp_member_id', 'm.member_id'), 'likes')->get())]);
    }

    /** One biography */
    public function show(int $id): View|Response
    {
        $viewer = $this->auth->player()?->member_id;
        $member = Member::find($id);
        $profile = Profile::with('moderator.group')->find($id);
        // A biography that is not approved, or of a closed profile, is seen only by its author
        $open = $profile?->pp_moderators_confirm === Profile::APPROVED && $member?->profile_setup !== Member::PROFILE_CLOSED;
        if ($member === null || $profile === null || (! $open && $viewer !== $id)) {
            return response()->view('cabinet.message', ['title' => 'Биографии игроков', 'type' => 'info', 'text' => 'Биография с таким идентификатором не найдена'], 404);
        }

        return view('cabinet.bio', [
            'member' => $member,
            'profile' => $profile,
            'likes' => $this->likes($id),
            'liked' => $viewer !== null && DB::table('likes')->where('pp_member_id', $id)->where('member_id', $viewer)->exists(),
        ]);
    }

    /** The answer is shown by a script of the page */
    public function like(int $id): Response
    {
        if (! Profile::whereKey($id)->where('pp_about_me', '>', '')->where('pp_moderators_confirm', Profile::APPROVED)->exists()) {
            return response('', 404);
        }
        $added = DB::table('likes')->insertOrIgnore(['pp_member_id' => $id, 'member_id' => $this->auth->player()->member_id]);
        if ($added) {
            Cached::forget(self::LIST);
        }

        return response($added ? 'Мне нравится '.$this->likes($id) : 'Вы уже ставили отметку мне нравится');
    }

    /** Number of the marks "I like it" */
    private function likes(int $id): int
    {
        return DB::table('likes')->where('pp_member_id', $id)->count();
    }
}
