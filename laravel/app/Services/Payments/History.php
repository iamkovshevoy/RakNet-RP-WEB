<?php

namespace App\Services\Payments;

use App\Models\Member;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Payments of a player that are finished */
class History
{
    /** @return Collection<int, object{system: string, number: string, sum: float, money: int, date: ?Carbon}> new ones first */
    public function of(Member $member): Collection
    {
        // Old payments of UnitPay have the nick in place of the number of the account
        $unitpay = DB::table('unitpay_payments')->whereIn('account', [(string) $member->member_id, $member->name])->where('status', 1)->get()
            ->map(fn (object $row) => $this->row('UnitPay', $row->unitpayId, $row->sum, $row->itemsCount, $row->dateComplete ? Carbon::parse($row->dateComplete) : null));
        $robokassa = DB::table('robokassa')->where('userid', $member->member_id)->where('status1', 1)->get()
            ->map(fn (object $row) => $this->row('Robokassa', $row->id_order, $row->itemsCount, $row->money, Carbon::canBeCreatedFromFormat($row->odate, 'd.m.Y H:i') ? Carbon::createFromFormat('d.m.Y H:i', $row->odate) : null));

        return $unitpay->concat($robokassa)->sortByDesc('date')->values();
    }

    /** The same fields for both systems: what was paid and the value of the code */
    private function row(string $system, string $number, float|string $sum, int $money, ?Carbon $date): object
    {
        return (object) ['system' => $system, 'number' => $number, 'sum' => (float) $sum, 'money' => $money, 'date' => $date];
    }
}
