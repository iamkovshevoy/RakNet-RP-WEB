<?php

namespace App\Services;

use App\Models\Member;
use App\Support\Refusal;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * The only way to change money and property of a player. One change is one transaction, and the row of the player is locked:
 * the next request waits and reads the new balance, and the player cannot enter the game in the middle.
 */
class OfflinePlayer
{
    /** The common answer to a player who is in the game */
    public const IN_GAME = 'Ваш персонаж находится на сервере.';

    /**
     * Returns null or the reason of the refusal. After a Refusal nothing is changed.
     *
     * @param  Closure(Member): void  $change  gets the fresh account
     */
    public function change(int $id, Closure $change): ?string
    {
        try {
            DB::transaction(function () use ($id, $change) {
                $member = Member::whereKey($id)->lockForUpdate()->firstOrFail();
                if ($member->Online !== 0) {
                    throw new Refusal(self::IN_GAME);
                }
                $change($member);
            });
        } catch (Refusal $refusal) {
            return $refusal->getMessage();
        }

        return null;
    }

    /** Takes the price from the donate balance. Works only inside of change(). */
    public function spend(Member $member, int $price): void
    {
        $paid = DB::table('members')->where('member_id', $member->member_id)->where('DonateMREAL', '>=', $price)->decrement('DonateMREAL', $price);
        if (! $paid) {
            throw new Refusal('На вашем счете недостаточно средств!');
        }
    }
}
