<?php

namespace App\Services;

use App\Models\Member;
use App\Support\Refusal;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Codes that a player gets for a payment. A code is activated by its owner or given to a friend. */
class DonateCodes
{
    /** The sum of all payments => VIP rank, the same table as in the game */
    private const VIP_RANKS = [800 => 3, 400 => 2, 200 => 1];

    /** The sum of all payments => discount in percent, the same table as in the game */
    private const DISCOUNTS = [6000 => 10, 3000 => 7, 1500 => 5, 500 => 3];

    /** Money of the game for one rouble */
    public const CASH_RATE = 500;

    /** Long enough not to be guessed: 32 letters in 12 places */
    private const LENGTH = 12;

    /** Without I, O, 0 and 1 */
    private const LETTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const NOT_FOUND = 'Выберите донат код.';

    public function __construct(private OfflinePlayer $players) {}

    /** @return Collection<int, object> own codes, then gifts. The name is of the friend who has given the code. */
    public function of(Member $member): Collection
    {
        return $this->available($member)->leftJoin('members as m', 'm.member_id', '=', 'd.member')
            ->orderBy('d.give')->orderBy('d.id')->get(['d.id', 'd.code', 'd.money', 'd.give', 'm.name']);
    }

    /** @return Collection<int, string> number of the account => nick */
    public function friends(Member $member): Collection
    {
        return DB::table('profile_friends as f')->join('members as m', 'm.member_id', '=', 'f.friends_friend_id')
            ->where('f.friends_member_id', $member->member_id)->orderBy('m.name')->pluck('m.name', 'm.member_id');
    }

    /** Returns null or the reason of the refusal */
    public function activate(Member $member, int $id): ?string
    {
        return $this->players->change($member->member_id, function (Member $member) use ($id) {
            $code = $this->available($member)->where('d.id', $id)->lockForUpdate()->first(['d.id', 'd.money']);
            if ($code === null || ! DB::table('dcode')->where('id', $code->id)->delete()) {
                throw new Refusal(self::NOT_FOUND);
            }
            $paid = $member->DonateMOther + $code->money;
            DB::table('members')->where('member_id', $member->member_id)->update([
                'DonateMREAL' => $member->DonateMREAL + $code->money,
                'DonateMOther' => $paid,
                'DonateRank' => max($member->DonateRank, self::step(self::VIP_RANKS, $paid)),
            ]);
        });
    }

    /** Returns null or the reason of the refusal. A gift cannot be given again. */
    public function give(Member $member, int $id, int $friend): ?string
    {
        if (! $this->friends($member)->has($friend)) {
            return 'Выберите друга из списка.';
        }
        $given = DB::table('dcode')->where('id', $id)->where('member', $member->member_id)->where('give', 0)->update(['to_id' => $friend, 'give' => 1]);

        return $given ? null : 'Вы не можете подарить данный донат код.';
    }

    /** Called for a paid order, in the same transaction with its status */
    public function issue(int $member, int $money): void
    {
        do {
            $code = '';
            for ($i = 0; $i < self::LENGTH; $i++) {
                $code .= self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)];
            }
        } while (DB::table('dcode')->where('code', $code)->exists());
        DB::table('dcode')->insert(['member' => $member, 'money' => $money, 'code' => $code, 'to_id' => 0, 'give' => 0]);
    }

    /** Discount in percent for the sum of the previous payments */
    public static function discount(int $paid): int
    {
        return self::step(self::DISCOUNTS, $paid);
    }

    /** What the player pays for a code of this value */
    public static function total(Member $member, int $money): float
    {
        return round($money * (100 - self::discount($member->DonateMOther)) / 100, 2);
    }

    /** The value of the code for what the player has paid */
    public static function money(Member $member, float $total): int
    {
        return (int) floor(round($total * 100 / (100 - self::discount($member->DonateMOther)), 1));
    }

    /**
     * The value of the highest step that is reached. The steps go from the highest one down.
     *
     * @param  array<int, int>  $steps
     */
    private static function step(array $steps, int $paid): int
    {
        foreach ($steps as $sum => $value) {
            if ($paid >= $sum) {
                return $value;
            }
        }

        return 0;
    }

    /** Codes that the player can activate: own ones that are not given away, and gifts */
    private function available(Member $member): Builder
    {
        return DB::table('dcode as d')->where(fn (Builder $query) => $query
            ->where(fn (Builder $own) => $own->where('d.member', $member->member_id)->where('d.give', 0))
            ->orWhere(fn (Builder $gift) => $gift->where('d.to_id', $member->member_id)->where('d.give', 1)));
    }
}
