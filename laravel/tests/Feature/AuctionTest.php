<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Services\OfflinePlayer;
use Illuminate\Support\Facades\DB;
use Tests\CabinetTestCase;

/** The auction: bids, returned money and vehicles */
class AuctionTest extends CabinetTestCase
{
    private function vehicle(Member $owner, array $values = []): int
    {
        return $this->row('vehicles_player', $values + ['Model' => 411, 'Owned' => $owner->member_id, 'C5' => 77, 'Probeg' => 12.5, 'vDate' => 1700000000, 'vPaintJob' => -1]);
    }

    private function lot(Member $owner, array $values = []): int
    {
        return $this->row('veh_auction', $values + ['Model' => 411, 'Owned' => $owner->member_id, 'auc_start' => 1000]);
    }

    private function refused(string $url, array $data, string $reason): void
    {
        $this->post($url, $data)->assertRedirect()->assertSessionHas('result', fn (array $result) => $result[0] === 'danger' && str_contains($result[1], $reason));
    }

    private function accepted(string $url, array $data): void
    {
        $this->post($url, $data)->assertRedirect()->assertSessionHas('result.0', 'success');
    }

    /** @return array<string, array<int, object>> */
    private function state(): array
    {
        return array_map(fn (string $table) => DB::table($table)->get()->all(), ['vehicles_player', 'veh_auction', 'cash_back', 'members']);
    }

    public function test_guest_and_player_in_the_game_change_nothing(): void
    {
        foreach (['/auction/auto', '/auction/my'] as $url) {
            $this->get($url)->assertRedirect('http://ucp.test/login');
        }
        foreach (['open', 'bid', 'withdraw', 'sell'] as $action) {
            $this->post("/auction/{$action}")->assertRedirect('http://ucp.test/login');
        }

        $member = $this->member('Ingame_Seller', ['Cash' => 90000]);
        $other = $this->member('Other_Seller');
        $this->play($member);
        $vehicle = $this->vehicle($member);
        $own = $this->lot($member, ['auc_member_id' => $other->member_id, 'auc_price' => 2000]);
        $foreign = $this->lot($other);
        DB::table('members')->where('member_id', $member->member_id)->update(['Online' => 1]);
        $before = $this->state();
        $this->refused('/auction/open', ['vehicle' => $vehicle, 'start' => 5000], OfflinePlayer::IN_GAME);
        $this->refused('/auction/bid', ['lot' => $foreign, 'price' => 5000], OfflinePlayer::IN_GAME);
        $this->refused('/auction/withdraw', ['lot' => $own], OfflinePlayer::IN_GAME);
        $this->refused('/auction/sell', ['lot' => $own, 'price' => 2000], OfflinePlayer::IN_GAME);
        $this->assertEquals($before, $this->state());
    }

    public function test_vehicle_is_put_up_and_taken_back_unchanged(): void
    {
        $member = $this->member('Lot_Owner');
        $foreign = $this->vehicle($this->member('Lot_Stranger'));
        $vehicle = $this->vehicle($member);
        $row = (array) DB::table('vehicles_player')->where('ID', $vehicle)->first();
        $this->play($member)->get('/auction/auto')->assertOk()->assertSee('Выставить');

        foreach (['999', '5000001', '-5000', 'abc', '', '99999999999'] as $start) {
            $this->refused('/auction/open', ['vehicle' => $vehicle, 'start' => $start], 'Начальная ставка');
        }
        $this->refused('/auction/open', ['vehicle' => $foreign, 'start' => 5000], 'Выберите транспорт');
        $this->accepted('/auction/open', ['vehicle' => $vehicle, 'start' => '5 000']);
        $this->refused('/auction/open', ['vehicle' => $vehicle, 'start' => 5000], 'Выберите транспорт');

        $this->assertDatabaseMissing('vehicles_player', ['ID' => $vehicle]);
        $this->assertEquals(['auc_start' => 5000] + $row, (array) DB::table('veh_auction')->where('ID', $vehicle)->first());
        $this->get('/auction/my')->assertOk()->assertSee('5,000$')->assertSee('Снять')->assertDontSee('Продать ');
        $this->refused('/auction/sell', ['lot' => $vehicle, 'price' => 0], 'некому');

        $this->accepted('/auction/withdraw', ['lot' => $vehicle]);
        $this->refused('/auction/withdraw', ['lot' => $vehicle], 'уже нет');
        $this->assertEquals($row, (array) DB::table('vehicles_player')->where('ID', $vehicle)->first());
        $this->assertDatabaseMissing('veh_auction', ['ID' => $vehicle]);
        $this->assertDatabaseCount('cash_back', 0);
    }

    public function test_bid(): void
    {
        $owner = $this->member('Bid_Owner');
        $first = $this->member('Bid_First', ['Cash' => 6000]);
        $second = $this->member('Bid_Second', ['Cash' => 9000]);
        $lot = $this->lot($owner, ['auc_start' => 5000]);

        $this->play($first);
        foreach (['5000', '4999', '-9000', 'abc', ''] as $price) {
            $this->refused('/auction/bid', ['lot' => $lot, 'price' => $price], 'больше 5,000');
        }
        $this->refused('/auction/bid', ['lot' => $lot, 'price' => 6001], 'недостаточно');
        $this->refused('/auction/bid', ['lot' => $lot + 1000, 'price' => 6000], 'уже нет');
        $this->accepted('/auction/bid', ['lot' => $lot, 'price' => 6000]);
        $this->refused('/auction/bid', ['lot' => $lot, 'price' => 7000], 'уже ваша');
        $this->assertSame(0, $first->fresh()->Cash);
        $this->assertDatabaseCount('cash_back', 0);

        $this->play($second);
        $this->refused('/auction/bid', ['lot' => $lot, 'price' => 6000], 'больше 6,000');
        $this->accepted('/auction/bid', ['lot' => $lot, 'price' => '6,500']);
        $this->assertSame(2500, $second->fresh()->Cash);
        $this->assertDatabaseHas('cash_back', ['c_member_id' => $first->member_id, 'c_cash' => 6000]);
        $this->assertDatabaseHas('veh_auction', ['ID' => $lot, 'auc_member_id' => $second->member_id, 'auc_price' => 6500, 'auc_start' => 5000]);

        $this->play($owner)->get('/auction/auto')->assertSee('Bid_Second - 6,500$')->assertSee('Ваш лот');
        $this->refused('/auction/bid', ['lot' => $lot, 'price' => 9000], 'свой лот');
    }

    public function test_sale(): void
    {
        $owner = $this->member('Sale_Owner', ['Cash' => 100]);
        // The buyer may be in the game: only the vehicle is added
        $buyer = $this->member('Sale_Bidder', ['Cash' => 5, 'Online' => 1]);
        $lot = $this->lot($owner, ['auc_member_id' => $buyer->member_id, 'auc_price' => 8000]);

        $this->play($this->member('Sale_Stranger'));
        $this->refused('/auction/sell', ['lot' => $lot, 'price' => 8000], 'уже нет');
        $this->refused('/auction/withdraw', ['lot' => $lot], 'уже нет');

        $this->play($owner)->get('/auction/my')->assertSee('Sale_Bidder')->assertSee('Продать');
        $this->refused('/auction/sell', ['lot' => $lot, 'price' => 7000], 'изменилась');
        $this->accepted('/auction/sell', ['lot' => $lot, 'price' => 8000]);
        $this->refused('/auction/sell', ['lot' => $lot, 'price' => 8000], 'уже нет');
        $this->assertSame([8100, 5], [$owner->fresh()->Cash, $buyer->fresh()->Cash]);
        $this->assertDatabaseHas('vehicles_player', ['ID' => $lot, 'Owned' => $buyer->member_id, 'auc_member_id' => 0, 'auc_price' => 0, 'auc_start' => 0]);
        $this->assertDatabaseMissing('veh_auction', ['ID' => $lot]);
        $this->assertDatabaseCount('cash_back', 0);
    }

    public function test_withdrawn_lot_returns_the_bid(): void
    {
        $owner = $this->member('Back_Owner');
        $bidder = $this->member('Back_Bidder');
        $lot = $this->lot($owner, ['auc_member_id' => $bidder->member_id, 'auc_price' => 4000]);
        $this->play($owner);
        $this->accepted('/auction/withdraw', ['lot' => $lot]);
        $this->assertDatabaseHas('cash_back', ['c_member_id' => $bidder->member_id, 'c_cash' => 4000]);
        $this->assertDatabaseHas('vehicles_player', ['ID' => $lot, 'Owned' => $owner->member_id]);
    }
}
