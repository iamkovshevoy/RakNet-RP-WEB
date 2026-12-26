<?php

namespace Tests\Feature;

use App\Mail\Letter;
use App\Models\Member;
use App\Services\OfflinePlayer;
use App\Services\Shop;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\CabinetTestCase;

/** R-Shop and donate codes */
class ShopTest extends CabinetTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function buyer(string $name, int $money, array $values = []): Member
    {
        $member = $this->member($name, $values + ['DonateMREAL' => $money, 'Pnumber' => 1234567]);
        $this->play($member);

        return $member;
    }

    private function code(Member $owner, int $money, array $values = []): int
    {
        return $this->row('dcode', $values + ['member' => $owner->member_id, 'code' => bin2hex(random_bytes(6)), 'money' => $money]);
    }

    private function refused(string $url, array $data, string $reason): void
    {
        $this->post($url, $data)->assertRedirect()->assertSessionHas('result', fn (array $result) => $result[0] === 'danger' && str_contains($result[1], $reason));
    }

    private function accepted(string $url, array $data): void
    {
        $this->post($url, $data)->assertRedirect()->assertSessionHas('result.0', 'success');
    }

    public function test_guest_and_player_in_the_game_buy_nothing(): void
    {
        foreach (['/shop', '/codes'] as $url) {
            $this->get($url)->assertRedirect('http://ucp.test/login');
        }
        foreach (['/shop/car', '/shop/number', '/shop/number/check', '/shop/name', '/codes/activate', '/codes/give'] as $url) {
            $this->post($url)->assertRedirect('http://ucp.test/login');
        }

        $member = $this->buyer('Ingame_Buyer', 5000);
        $code = $this->code($member, 100);
        DB::table('members')->where('member_id', $member->member_id)->update(['Online' => 1]);
        $before = (array) DB::table('members')->where('member_id', $member->member_id)->first();
        $price = DB::table('veh_rub')->where('model', 409)->value('price');
        $this->refused('/shop/car', ['model' => 409, 'price' => $price], OfflinePlayer::IN_GAME);
        $this->refused('/shop/number', ['number' => '7391'], OfflinePlayer::IN_GAME);
        $this->refused('/shop/name', ['oname' => 'Ingame_Buyer', 'name' => 'Other_Buyer'], OfflinePlayer::IN_GAME);
        $this->refused('/codes/activate', ['code' => $code], OfflinePlayer::IN_GAME);
        $this->assertSame($before, (array) DB::table('members')->where('member_id', $member->member_id)->first());
        $this->assertDatabaseHas('dcode', ['id' => $code]);
        $this->assertDatabaseMissing('rshop', ['userid' => $member->member_id]);
        Mail::assertNothingSent();
    }

    public function test_car(): void
    {
        $price = DB::table('veh_rub')->where('model', 409)->value('price');
        $member = $this->buyer('Car_Buyer', $price + 1);
        $this->get('/shop')->assertOk()->assertSee('Stretch')->assertSee('Первая смена имени бесплатная');
        $this->refused('/shop/car', ['model' => 409, 'price' => 1], 'изменилась');
        $this->refused('/shop/car', ['model' => 411, 'price' => $price], 'Выберите');
        $this->refused('/shop/car', ['price' => $price], 'Выберите');

        $this->accepted('/shop/car', ['model' => 409, 'price' => $price]);
        $this->assertSame(1, $member->fresh()->DonateMREAL);
        $this->assertDatabaseHas('vehicles_player', ['Owned' => $member->member_id, 'Model' => 409, 'Fuel' => 40, 'vehicleHealth' => 1000, 'BASE_TYPE' => 3, 'vPaintJob' => -1]);
        $this->assertDatabaseHas('rshop', ['userid' => $member->member_id, 'name' => 'Car_Buyer', 'item' => 8, 'value' => 409]);

        $this->refused('/shop/car', ['model' => 409, 'price' => $price], 'недостаточно');
        $this->assertSame(1, DB::table('vehicles_player')->where('Owned', $member->member_id)->count());
        $this->assertSame(1, DB::table('rshop')->where('userid', $member->member_id)->count());
    }

    public function test_sale(): void
    {
        config(['raknet.shop_sale' => true]);
        $price = DB::table('veh_rubax')->where('model', 409)->value('price');
        $member = $this->buyer('Sale_Buyer', $price);
        $this->accepted('/shop/car', ['model' => 409, 'price' => $price]);
        $this->assertSame(0, $member->fresh()->DonateMREAL);
    }

    public function test_an_error_in_the_middle_changes_nothing(): void
    {
        $member = $this->buyer('Half_Buyer', 100);
        $players = app(OfflinePlayer::class);
        $error = $players->change($member->member_id, function (Member $fresh) use ($players) {
            $players->spend($fresh, 60);
            throw new Refusal('stop');
        });
        $this->assertSame('stop', $error);
        $this->assertSame(100, $member->fresh()->DonateMREAL);
    }

    public function test_number(): void
    {
        foreach (['7391' => 40, '7711' => 40, '7771' => 50, '77777777' => 100, '' => 40] as $number => $price) {
            $this->assertSame($price, Shop::numberPrice((string) $number));
        }
        $member = $this->buyer('Phone_Buyer', 90);
        $this->member('Phone_Owner', ['Pnumber' => 73915]);
        foreach (['' => 'Заполните', '123' => 'от 4 до 8', '123456789' => 'от 4 до 8', '0123' => 'от 4 до 8', '12a4' => 'от 4 до 8', '-1234' => 'от 4 до 8',
            '73915' => 'используется', '888555' => 'используется', '77777777' => 'недостаточно'] as $number => $reason) {
            foreach (['/shop/number', '/shop/number/check'] as $url) {
                $this->refused($url, ['number' => (string) $number], $reason);
            }
        }
        $this->post('/shop/number/check', ['number' => '7771'])->assertSessionHas('result', ['success', 'Номер 7771 свободен. Цена: 50 руб.']);
        $this->assertSame(1234567, $member->fresh()->Pnumber);

        $this->accepted('/shop/number', ['number' => '7771']);
        $this->assertSame([7771, 40], [$member->fresh()->Pnumber, $member->fresh()->DonateMREAL]);
        $this->assertDatabaseHas('rshop', ['userid' => $member->member_id, 'item' => 7, 'value' => 0]);
        $this->refused('/shop/number', ['number' => '7771'], 'недостаточно');
        $this->assertSame(40, $member->fresh()->DonateMREAL);
    }

    public function test_name(): void
    {
        $member = $this->buyer('Name_Buyer', 45);
        $this->member('Taken_Nick');
        foreach ([['', 'Fresh_Nick', 'Заполните'], ['Wrong_Nick', 'Fresh_Nick', 'Неверно'], ['Name_Buyer', 'Name_Buyer', 'не должны'], ['Name_Buyer', 'A_bcd', 'от 6 до 24'],
            ['Name_Buyer', 'Fresh_Nick1', 'латинскими'], ['Name_Buyer', 'FreshNick', 'латинскими'], ['Name_Buyer', 'Иван_Петров', 'латинскими'], ['Name_Buyer', 'taken_nick', 'занято']] as [$old, $new, $reason]) {
            $this->refused('/shop/name', ['oname' => $old, 'name' => $new], $reason);
        }
        $this->assertSame('Name_Buyer', $member->fresh()->name);

        $this->accepted('/shop/name', ['oname' => 'Name_Buyer', 'name' => 'Fresh_Nick']);
        $this->assertDatabaseHas('members', ['member_id' => $member->member_id, 'name' => 'Fresh_Nick', 'members_display_name' => 'Fresh_Nick', 'members_l_username' => 'fresh_nick',
            'members_l_display_name' => 'fresh_nick', 'members_seo_name' => 'fresh-nick', 'cname' => 1, 'DonateMREAL' => 45]);
        $this->assertDatabaseHas('name', ['userid' => $member->member_id, 'Oldname' => 'Name_Buyer', 'Newname' => 'Fresh_Nick']);
        Mail::assertSent(Letter::class, fn (Letter $letter) => $letter->hasTo($member->email));

        // The second change is paid, also when only the case differs
        $this->accepted('/shop/name', ['oname' => 'Fresh_Nick', 'name' => 'Fresh_nick']);
        $this->assertSame(15, $member->fresh()->DonateMREAL);
        $this->refused('/shop/name', ['oname' => 'Fresh_nick', 'name' => 'Third_Nick'], 'недостаточно');
        $this->post('/logout');
        $this->play($member->fresh())->get('/user')->assertOk()->assertSee('Fresh_nick');
    }

    public function test_code_is_activated_once(): void
    {
        $member = $this->buyer('Code_Owner', 10, ['DonateMOther' => 150, 'DonateRank' => 0]);
        $code = $this->code($member, 300);
        $foreign = $this->code($this->member('Code_Stranger'), 500);
        $this->get('/codes')->assertOk()->assertSee('300 руб.')->assertDontSee('500 руб.');
        $this->refused('/codes/activate', ['code' => $foreign], 'Выберите');
        $this->refused('/codes/activate', [], 'Выберите');

        $this->post('/codes/activate', ['code' => $code])->assertSessionHas('result', ['success', 'Вы успешно активировали донат-код на сумму 300 руб.']);
        $this->refused('/codes/activate', ['code' => $code], 'Выберите');
        $fresh = $member->fresh();
        $this->assertSame([310, 450, 2], [$fresh->DonateMREAL, $fresh->DonateMOther, $fresh->DonateRank]);
        $this->assertDatabaseHas('dcode', ['id' => $foreign]);
    }

    public function test_rank_is_never_lowered(): void
    {
        $member = $this->buyer('Rank_Owner', 0, ['DonateRank' => 3]);
        $this->accepted('/codes/activate', ['code' => $this->code($member, 5)]);
        $this->assertSame(3, $member->fresh()->DonateRank);
    }

    public function test_gift(): void
    {
        $member = $this->buyer('Gift_Owner', 0);
        $friend = $this->member('Gift_Friend');
        $stranger = $this->member('Gift_Stranger');
        $this->row('profile_friends', ['friends_member_id' => $member->member_id, 'friends_friend_id' => $friend->member_id]);
        $code = $this->code($member, 250);
        $foreign = $this->code($stranger, 1);

        $this->refused('/codes/give', ['code' => $code, 'friend' => $stranger->member_id], 'Выберите друга');
        $this->refused('/codes/give', ['code' => $foreign, 'friend' => $friend->member_id], 'не можете');
        $this->accepted('/codes/give', ['code' => $code, 'friend' => $friend->member_id]);
        $this->refused('/codes/give', ['code' => $code, 'friend' => $friend->member_id], 'не можете');
        $this->refused('/codes/activate', ['code' => $code], 'Выберите');

        $this->play($friend)->get('/codes')->assertSee('Подарок от Gift_Owner')->assertSee('250 руб.');
        $this->accepted('/codes/activate', ['code' => $code]);
        $this->assertSame([250, 1], [$friend->fresh()->DonateMREAL, $friend->fresh()->DonateRank]);
        $this->assertSame(0, $member->fresh()->DonateMREAL);
    }
}
