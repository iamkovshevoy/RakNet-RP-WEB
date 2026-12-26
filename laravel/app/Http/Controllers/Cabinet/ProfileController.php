<?php

namespace App\Http\Controllers\Cabinet;

use App\Models\House;
use App\Models\Member;
use App\Models\PlayerVehicle;
use App\Models\Profile;
use App\Services\CabinetAuth;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Profiles of players */
class ProfileController
{
    public function __construct(private CabinetAuth $auth) {}

    /** The own profile with the inventory, the house and the balance */
    public function own(): View
    {
        $member = $this->auth->player();
        $profile = Profile::find($member->member_id);

        return view('cabinet.profile-own', $this->shared($member, $profile) + [
            'inventory' => $member->inventory(),
            'house' => House::where('Owned', $member->member_id)->orderBy('ID')->first(['ID', 'hCash']),
            'refusal' => $this->refusal($profile),
        ]);
    }

    /** A profile as others see it. A closed one is not shown. */
    public function show(int $id): View|Response
    {
        if ($this->auth->player()?->member_id === $id) {
            return $this->own();
        }
        $member = Member::find($id);
        if ($member === null) {
            return response()->view('cabinet.message', ['title' => 'Профиль', 'type' => 'info', 'text' => 'Пользователь с таким идентификатором не найден'], 404);
        }
        if ($member->profile_setup >= Member::PROFILE_CLOSED) {
            return view('cabinet.message', ['title' => "Просмотр профиля {$member->name}", 'type' => 'danger', 'text' => 'Данный пользователь запретил просматривать его профиль.']);
        }

        return view('cabinet.profile-other', $this->shared($member, Profile::find($id)));
    }

    /** The part that both profiles have */
    private function shared(Member $member, ?Profile $profile): array
    {
        return [
            'member' => $member,
            'photo' => $profile?->pp_main_photo,
            'biography' => $profile?->pp_moderators_confirm === Profile::APPROVED ? $profile->pp_about_me : '',
            'vehicles' => PlayerVehicle::where('Owned', $member->member_id)->orderBy('ID')->get(['ID', 'Model', 'Probeg', 'vColor1', 'vColor2', 'vDate']),
        ];
    }

    /** Why the biography was declined. The player is told once. */
    private function refusal(?Profile $profile): ?string
    {
        if ($profile === null || $profile->pp_check_reason !== 1 || ! in_array($profile->pp_moderators_confirm, [Profile::DECLINED, Profile::RETURNED], true)) {
            return null;
        }
        Profile::whereKey($profile->pp_member_id)->update(['pp_check_reason' => 0]);
        $change = $profile->pp_moderators_confirm === Profile::RETURNED ? ' на изменение' : '';

        return "Ваша биография была отклонена{$change} модератором по причине: {$profile->pp_mod_reason}.";
    }
}
