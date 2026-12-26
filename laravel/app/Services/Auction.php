<?php

namespace App\Services;

use App\Models\AuctionLot;
use App\Models\Member;
use App\Support\Refusal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The auction of vehicles for the money of the game. A vehicle on sale is moved from `vehicles_player` to `veh_auction` as it is.
 * The money of the last bid is kept by the lot. A bid that has lost goes to `cash_back`: the player takes it from a bank in the game.
 * Every change returns null or the reason of the refusal.
 */
class Auction
{
    /** Limits of the first bid, in the money of the game */
    public const START_MIN = 1000;

    public const START_MAX = 5000000;

    private const NOT_FOUND = 'Этого лота уже нет на аукционе.';

    public function __construct(private OfflinePlayer $players) {}

    /** @return Collection<int, AuctionLot> with nicks of the owner and of the last bidder */
    public function lots(): Collection
    {
        return $this->named()->get();
    }

    /** @return Collection<int, AuctionLot> */
    public function lotsOf(Member $member): Collection
    {
        return $this->named()->where('a.Owned', $member->member_id)->get();
    }

    /** @return Collection<int, object> vehicles that the player can put up for sale */
    public function vehicles(Member $member): Collection
    {
        return DB::table('vehicles_player')->where('Owned', $member->member_id)->orderBy('ID')->get(['ID', 'Model', 'Probeg']);
    }

    /** Puts a vehicle up for sale */
    public function open(Member $member, int $vehicle, int $start): ?string
    {
        if ($start < self::START_MIN || $start > self::START_MAX) {
            return 'Начальная ставка не может быть меньше '.number_format(self::START_MIN).'$ и больше '.number_format(self::START_MAX).'$!';
        }

        return $this->players->change($member->member_id, function (Member $member) use ($vehicle, $start) {
            if (! DB::table('vehicles_player')->where('ID', $vehicle)->where('Owned', $member->member_id)->lockForUpdate()->exists()) {
                throw new Refusal('Выберите транспорт из списка.');
            }
            $this->move('vehicles_player', 'veh_auction', $vehicle);
            AuctionLot::whereKey($vehicle)->update(['auc_start' => $start, 'auc_price' => 0, 'auc_member_id' => 0]);
        });
    }

    /** Takes the money at once. The previous bidder gets the money back. */
    public function bid(Member $member, int $id, int $price): ?string
    {
        return $this->players->change($member->member_id, function (Member $member) use ($id, $price) {
            $lot = AuctionLot::whereKey($id)->lockForUpdate()->first() ?? throw new Refusal(self::NOT_FOUND);
            $error = match (true) {
                $lot->Owned === $member->member_id => 'Вы не можете повысить ставку на свой лот!',
                $lot->auc_member_id === $member->member_id => 'Последняя ставка на этот лот уже ваша!',
                $price <= $lot->price() => 'Ставка должна быть больше '.number_format($lot->price()).'$!',
                $price > $member->Cash => 'У вашего персонажа недостаточно наличных!',
                default => null,
            };
            if ($error !== null) {
                throw new Refusal($error);
            }
            DB::table('members')->where('member_id', $member->member_id)->decrement('Cash', $price);
            $this->giveBack($lot);
            AuctionLot::whereKey($id)->update(['auc_member_id' => $member->member_id, 'auc_price' => $price]);
        });
    }

    /** The owner takes the vehicle back */
    public function withdraw(Member $member, int $id): ?string
    {
        return $this->players->change($member->member_id, function (Member $member) use ($id) {
            $lot = $this->own($member, $id);
            $this->close($lot, $member->member_id);
            $this->giveBack($lot);
        });
    }

    /**
     * The owner sells the vehicle to the last bidder.
     *
     * @param  int  $price  the bid that the owner has seen
     */
    public function sell(Member $member, int $id, int $price): ?string
    {
        return $this->players->change($member->member_id, function (Member $member) use ($id, $price) {
            $lot = $this->own($member, $id);
            if (! $lot->auc_member_id) {
                throw new Refusal('Продавать некому: ставок на этот лот ещё не было.');
            }
            if ($lot->auc_price !== $price) {
                throw new Refusal('Ставка изменилась. Посмотрите её ещё раз.');
            }
            $this->close($lot, $lot->auc_member_id);
            DB::table('members')->where('member_id', $member->member_id)->increment('Cash', $lot->auc_price);
        });
    }

    /** The lot of this player, locked until the end of the transaction */
    private function own(Member $member, int $id): AuctionLot
    {
        return AuctionLot::whereKey($id)->where('Owned', $member->member_id)->lockForUpdate()->first() ?? throw new Refusal(self::NOT_FOUND);
    }

    /** Moves the vehicle back to the game and gives it to the new owner */
    private function close(AuctionLot $lot, int $owner): void
    {
        $this->move('veh_auction', 'vehicles_player', $lot->ID);
        DB::table('vehicles_player')->where('ID', $lot->ID)->update(['Owned' => $owner, 'auc_member_id' => 0, 'auc_price' => 0, 'auc_start' => 0]);
    }

    /** Both tables have the same columns in the same order */
    private function move(string $from, string $to, int $id): void
    {
        DB::insert("INSERT INTO `{$to}` SELECT * FROM `{$from}` WHERE `ID` = ?", [$id]);
        DB::table($from)->where('ID', $id)->delete();
    }

    /** The last bid goes to `cash_back`. The balance of the bidder is not touched: that player may be in the game. */
    private function giveBack(AuctionLot $lot): void
    {
        if ($lot->auc_member_id) {
            DB::table('cash_back')->insert(['c_member_id' => $lot->auc_member_id, 'c_cash' => $lot->auc_price]);
        }
    }

    /** The lots with the nicks, common for both lists */
    private function named(): Builder
    {
        return AuctionLot::from('veh_auction as a')->leftJoin('members as o', 'o.member_id', '=', 'a.Owned')->leftJoin('members as b', 'b.member_id', '=', 'a.auc_member_id')
            ->orderBy('a.ID')->select(['a.ID', 'a.Model', 'a.Owned', 'a.Probeg', 'a.vDate', 'a.auc_member_id', 'a.auc_price', 'a.auc_start', 'o.name as owner', 'b.name as bidder']);
    }
}
