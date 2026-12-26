<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Services\DonateCodes;
use Illuminate\Support\Facades\DB;
use Tests\CabinetTestCase;

/** Payments: signatures, sums and one code for one payment */
class PaymentTest extends CabinetTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['logging.channels.payments' => config('logging.channels.null')]);
    }

    /** @return array<string, string> fields of the form to the payment system */
    private function order(string $system, int $money): array
    {
        $page = $this->post("/pay/{$system}", ['money' => (string) $money])->assertOk()->getContent();
        preg_match_all('/<input type="hidden" name="(\w+)" value="([^"]*)">/', $page, $found);

        return array_map(fn (string $value) => html_entity_decode($value, ENT_QUOTES), array_combine($found[1], $found[2]));
    }

    /** @return array<string, string> the notification of Robokassa: the sum has six digits after the point */
    private function paid(array $order, array $changes = [], string $password = 'test-two'): array
    {
        $data = $changes + ['OutSum' => number_format((float) $order['OutSum'], 6, '.', ''), 'InvId' => $order['InvId'], 'Shp_item' => $order['Shp_item'], 'Fee' => '', 'EMail' => ' a@b.c '];

        return ['SignatureValue' => strtoupper(md5("{$data['OutSum']}:{$data['InvId']}:{$password}:Shp_item={$data['Shp_item']}"))] + $data;
    }

    /** @return array{result?: array{message: string}, error?: array{message: string}} the answer to a signed notification of UnitPay */
    private function unitpay(string $method, array $changes, string $secret = 'test-secret'): array
    {
        $params = $changes + ['unitpayId' => '777', 'projectId' => '1', 'orderSum' => '100.00', 'orderCurrency' => 'RUB', 'payerSum' => '100.00', 'test' => '0', '3ds' => '1', 'errorMessage' => '', 'operator' => ' x '];
        ksort($params, SORT_STRING);
        $params['signature'] = hash('sha256', implode('{up}', [$method, ...array_values($params), $secret]));

        return $this->get('/payments/index.php?'.http_build_query(['method' => $method, 'params' => $params]))->assertOk()->json();
    }

    private function codes(Member $member): array
    {
        return DB::table('dcode')->where('member', $member->member_id)->pluck('money')->all();
    }

    public function test_only_a_player_makes_orders(): void
    {
        $this->get('/pay')->assertRedirect('http://ucp.test/login');
        $this->post('/pay/robokassa', ['money' => '100'])->assertRedirect('http://ucp.test/login');
        $this->post('/pay/unitpay', ['money' => '100'])->assertRedirect('http://ucp.test/login');

        $this->play($this->member('Order_Player'))->get('/pay')->assertOk()->assertSee('Robokassa')->assertSee('UnitPay');
        foreach (['', '0', '-5', '1.5', '100000', 'abc', ['5']] as $money) {
            $this->post('/pay/robokassa', ['money' => $money])->assertRedirect()->assertSessionHas('result.0', 'danger');
        }
        $this->assertDatabaseCount('robokassa', 0);
    }

    public function test_orders_are_limited(): void
    {
        $this->play($this->member('Many_Orders'));
        for ($i = 0; $i < 20; $i++) {
            $this->order('robokassa', 10);
        }
        $this->post('/pay/robokassa', ['money' => '10'])->assertRedirect()->assertSessionHas('result.0', 'danger');
        $this->assertSame(20, DB::table('robokassa')->distinct()->count('id_order'));
    }

    public function test_a_system_without_keys_is_off(): void
    {
        config(['raknet.robokassa.password2' => '', 'raknet.unitpay.secret_key' => null]);
        $member = $this->member('Off_Player');
        $this->play($member)->get('/pay')->assertOk()->assertSee('недоступно');
        $this->post('/pay/robokassa', ['money' => '100'])->assertNotFound();
        $this->post('/pay/unitpay', ['money' => '100'])->assertNotFound();
        // Signed with an empty key
        $this->post('/payment/result.php', $this->paid(['OutSum' => '1', 'InvId' => '1', 'Shp_item' => 'x'], [], ''))->assertContent('bad sign');
        $this->assertArrayHasKey('error', $this->unitpay('pay', ['account' => (string) $member->member_id], ''));
        $this->assertDatabaseCount('dcode', 0);
    }

    public function test_robokassa_gives_one_code(): void
    {
        $member = $this->member('Robo_Player', ['DonateMOther' => 1500]);
        $this->play($member);
        $order = $this->order('robokassa', 333);
        $this->assertSame('316.35', $order['OutSum']);
        $this->assertSame(md5("test-shop:316.35:{$order['InvId']}:test-one:Shp_item=Robo_Player"), $order['SignatureValue']);
        $this->assertDatabaseHas('robokassa', ['id_order' => $order['InvId'], 'userid' => $member->member_id, 'money' => 333, 'itemsCount' => 316.35, 'status1' => 0]);
        $this->get('/pay')->assertDontSee($order['InvId']);

        $good = $this->paid($order);
        foreach ([
            'bad sign' => [['SignatureValue' => $order['SignatureValue']] + $good, ['OutSum' => '1.000000'] + $good, ['Shp_item' => 'Other_Player'] + $good, ['InvId' => ['1']] + $good, [], $this->paid($order, [], 'test-one')],
            'order not found or wrong amount' => [$this->paid($order, ['OutSum' => '1.000000']), $this->paid($order, ['InvId' => '12345']), $this->paid($order, ['Shp_item' => 'Other_Player'])],
        ] as $answer => $requests) {
            foreach ($requests as $request) {
                $this->post('/payment/result.php', $request)->assertOk()->assertContent($answer);
            }
        }
        $this->assertSame([], $this->codes($member));

        // The notification may come by any method, more than once and while the player is in the game
        DB::table('members')->where('member_id', $member->member_id)->update(['Online' => 1]);
        $response = $this->post('/payment/result.php', $good)->assertContent("OK{$order['InvId']}");
        $this->assertSame([], $response->headers->getCookies());
        $this->get('/payment/result.php?'.http_build_query($good))->assertContent("OK{$order['InvId']}");
        $this->get('/payment/index.php?stage=3&'.http_build_query($good))->assertContent("OK{$order['InvId']}");
        $this->assertSame([333], $this->codes($member));
        $this->assertDatabaseHas('robokassa', ['id_order' => $order['InvId'], 'status' => 1, 'status1' => 1]);
        $this->get('/pay')->assertSee($order['InvId'])->assertSee('316.35 руб.');
    }

    public function test_robokassa_order_of_a_deleted_account(): void
    {
        $member = $this->member('Gone_Player');
        $this->play($member);
        $order = $this->order('robokassa', 100);
        DB::table('members')->where('member_id', $member->member_id)->delete();
        $this->post('/payment/result.php', $this->paid($order))->assertContent('account not found');
        $this->assertDatabaseHas('robokassa', ['id_order' => $order['InvId'], 'status1' => 0]);
        $this->assertDatabaseCount('dcode', 0);
    }

    public function test_unitpay_form(): void
    {
        $member = $this->member('Form_Player', ['DonateMOther' => 500]);
        $this->play($member);
        $order = $this->order('unitpay', 100);
        $this->assertSame([(string) $member->member_id, 'RUB', '97'], [$order['account'], $order['currency'], $order['sum']]);
        $this->assertSame(hash('sha256', "{$order['account']}{up}RUB{up}{$order['desc']}{up}97{up}test-secret"), $order['signature']);
        $this->post('/pay/unitpay', ['money' => '100'])->assertSee('action="https://unitpay.ru/pay/1-test"', false)->assertDontSee('test-secret');
        $this->assertDatabaseCount('unitpay_payments', 0);
    }

    public function test_unitpay_signature_of_the_documentation(): void
    {
        config(['raknet.unitpay.secret_key' => 'a1b1c1d1']);
        $signature = hash('sha256', 'check{up}tod{up}bob{up}sam{up}a1b1c1d1');
        $this->get("/payments/index.php?method=check&params[b]=bob&params[c]=sam&params[a]=tod&params[signature]={$signature}")->assertExactJson(['error' => ['message' => 'Invalid request']]);
    }

    public function test_unitpay_gives_one_code(): void
    {
        $member = $this->member('Unit_Player', ['DonateMOther' => 500]);
        $order = ['account' => (string) $member->member_id, 'orderSum' => '97.00'];

        $this->assertSame('Incorrect digital signature', $this->unitpay('pay', $order, 'wrong')['error']['message']);
        $this->get('/payments/index.php')->assertExactJson(['error' => ['message' => 'Incorrect digital signature']]);
        $this->get('/payments/index.php?method=pay&params[account][]=1&params[signature]=x')->assertExactJson(['error' => ['message' => 'Incorrect digital signature']]);
        foreach ([['orderCurrency' => 'USD'], ['orderSum' => '0.10'], ['orderSum' => '-97'], ['account' => $member->member_id.' '], ['account' => '99999999'], ['account' => 'Unit_Player'], ['unitpayId' => '']] as $changes) {
            $this->assertArrayHasKey('error', $this->unitpay('pay', $changes + $order), json_encode($changes));
        }
        $this->assertDatabaseCount('unitpay_payments', 0);

        $this->assertArrayHasKey('result', $this->unitpay('check', $order));
        $this->assertArrayHasKey('result', $this->unitpay('error', $order));
        $this->assertArrayHasKey('error', $this->unitpay('preauth', $order));
        $this->assertSame([], $this->codes($member));

        $this->assertSame('PAY is successful', $this->unitpay('pay', $order)['result']['message']);
        $this->assertSame('Payment has already been paid', $this->unitpay('pay', $order)['result']['message']);
        $this->assertArrayHasKey('error', $this->unitpay('pay', ['orderSum' => '500.00'] + $order));
        $this->assertSame([100], $this->codes($member));
        $this->assertDatabaseHas('unitpay_payments', ['unitpayId' => '777', 'account' => $order['account'], 'itemsCount' => 100, 'status' => 1]);
        $this->play($member)->get('/pay')->assertSee('777');
        $this->get('/codes')->assertSee('100 руб.');
    }

    public function test_return_pages_keep_the_session_and_give_nothing(): void
    {
        foreach (['/payment/index.php?stage=1' => 'paid', '/payment/1' => 'paid', '/payments/success.php?paymentId=1' => 'paid', '/payment/index.php?stage=2' => 'failed', '/payments/fail.php' => 'failed'] as $url => $state) {
            $response = $this->get($url)->assertRedirect("http://ucp.test/pay?state={$state}");
            $this->assertSame([], $response->headers->getCookies());
        }
        $this->post('/payment/index.php?stage=1', ['InvId' => 1])->assertRedirect('http://ucp.test/pay?state=paid');
        $this->get('/payment')->assertNotFound();
        $this->play($this->member('Back_Player'))->get('/pay?state=paid')->assertOk()->assertSee('Спасибо!');
        $this->assertDatabaseCount('dcode', 0);
    }

    public function test_the_price_and_the_value_match_for_every_sum(): void
    {
        foreach ([0, 500, 1500, 3000, 6000] as $paid) {
            $member = new Member;
            $member->DonateMOther = $paid;
            for ($money = 1; $money <= 99999; $money += $money < 1000 ? 1 : 97) {
                if (DonateCodes::money($member, DonateCodes::total($member, $money)) !== $money) {
                    $this->fail("discount for {$paid}, money {$money}");
                }
            }
        }
        $this->assertTrue(true);
    }
}
