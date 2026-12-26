<?php

namespace Tests\Feature;

use App\Mail\Letter;
use App\Models\Member;
use App\Support\ForumPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\CabinetTestCase;

/** Settings of the cabinet: the password, the security code and its reset, the login with the forum */
class SettingsTest extends CabinetTestCase
{
    private const NEW_PASSWORD = 'Another-1#';

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function change(array $values = [])
    {
        return $this->post('/settings/password', $values + ['oldpassword' => self::PASSWORD, 'newpassword' => self::NEW_PASSWORD, 'newpasswordtwo' => self::NEW_PASSWORD]);
    }

    /** The account with the code entered */
    private function playWithCode(string $name): Member
    {
        $member = $this->member($name, ['code' => '9876']);
        $this->play($member)->post('/login/code', ['code' => '9876'])->assertRedirect('http://ucp.test/user');

        return $member;
    }

    private function link(Member $member): string
    {
        $link = '';
        Mail::assertSent(Letter::class, function (Letter $letter) use ($member, &$link) {
            $link = $letter->link ?? $link;

            return $letter->link !== null && $letter->hasTo($member->email);
        });

        return $link;
    }

    public function test_guest_and_player_in_the_game_change_nothing(): void
    {
        foreach (['password', 'code/on', 'code/off', 'privacy'] as $action) {
            $this->post("/settings/{$action}")->assertRedirect('http://ucp.test/login');
        }
        $this->get('/settings')->assertRedirect('http://ucp.test/login');
        $this->get('/forgot')->assertRedirect('http://ucp.test/login');
        $this->post('/forgot')->assertRedirect('http://ucp.test/login');
        $this->get('/confirm/key')->assertRedirect('http://ucp.test/login');

        $member = $this->member('Busy_Player');
        $this->play($member);
        DB::table('members')->where('member_id', $member->member_id)->update(['Online' => 1]);
        $before = (array) DB::table('members')->where('member_id', $member->member_id)->first();
        $this->get('/settings')->assertSee('находится на сервере')->assertDontSee('oldpassword');
        $this->change()->assertSessionHas('result', ['danger', 'Ваш персонаж находится на сервере.']);
        $this->post('/settings/code/on')->assertSessionHas('result.0', 'danger');
        $this->post('/settings/privacy', ['select' => 2])->assertSessionHas('result.0', 'danger');
        $this->assertSame($before, (array) DB::table('members')->where('member_id', $member->member_id)->first());
        Mail::assertNothingSent();
    }

    public function test_password(): void
    {
        $member = $this->member('Pass_Player');
        $cookie = $this->post('/login', ['login' => $member->name, 'password' => self::PASSWORD, 'remember' => 1])->getCookie('raknet_remember')->getValue();
        $this->row('sessions', ['id' => 'forum-session', 'member_id' => $member->member_id]);
        foreach ([['oldpassword' => 'wrong'], ['newpassword' => ''], ['newpasswordtwo' => 'x'], ['newpassword' => self::PASSWORD], ['newpassword' => ['x']],
            ...array_map(fn (string $bad) => ['newpassword' => $bad, 'newpasswordtwo' => $bad], ['short', 'with space', 'Пароль12', 'dollar$1', 'back\\slash', str_repeat('a', 25)])] as $bad) {
            $this->change($bad)->assertRedirect('http://ucp.test/settings')->assertSessionHas('result.0', 'danger');
        }
        $this->assertSame($member->members_pass_bcrypt, $member->fresh()->members_pass_bcrypt);

        $this->change()->assertSessionHas('result.0', 'success');
        $changed = $member->fresh();
        $this->assertTrue(ForumPassword::verify($changed, self::NEW_PASSWORD));
        $this->assertStringStartsWith('$2y$12$', $changed->members_pass_bcrypt);
        $this->assertNotSame($member->member_login_key, $changed->member_login_key);
        $this->assertDatabaseMissing('sessions', ['member_id' => $member->member_id]);
        Mail::assertSent(Letter::class, fn (Letter $letter) => $letter->hasTo($member->email) && ! str_contains(implode($letter->lines), self::NEW_PASSWORD));
        $this->get('/user')->assertOk();

        $this->flushSession();
        $this->withCookie('raknet_remember', $cookie)->get('/user')->assertRedirect('http://ucp.test/login');
    }

    public function test_wrong_passwords_are_limited(): void
    {
        $member = $this->member('Guess_Player');
        $this->play($member);
        for ($i = 0; $i < 5; $i++) {
            $this->change(['oldpassword' => 'wrong'])->assertSessionHas('result.1', 'Неверно введён текущий пароль!');
        }
        $this->change()->assertSessionHas('result.1', 'Слишком много неверных паролей. Повторите через 15 минут.');
        $this->assertSame($member->members_pass_bcrypt, $member->fresh()->members_pass_bcrypt);
    }

    public function test_code_is_turned_on_and_off(): void
    {
        $member = $this->member('Codes_Player');
        $this->play($member)->post('/settings/code/on')->assertSessionHas('result.0', 'success');
        $code = $member->fresh()->code;
        $this->assertMatchesRegularExpression('/^\d{8}$/', $code);
        Mail::assertSent(Letter::class, fn (Letter $letter) => $letter->hasTo($member->email) && str_contains(implode($letter->lines), $code));
        $this->assertDatabaseHas('site_emails', ['member_id' => $member->member_id, 'since' => 0]);

        $this->get('/settings')->assertOk()->assertSee('offcode')->assertDontSee($code);
        $this->post('/settings/code/on')->assertSessionHas('result.1', 'Код безопасности уже включён.');
        $this->post('/settings/code/off', ['offcode' => $code])->assertSessionHas('result.0', 'success');
        $this->assertSame('', $member->fresh()->code);
        $this->get('/settings')->assertOk()->assertDontSee('offcode');
        $this->post('/settings/code/off', ['offcode' => ''])->assertRedirect('http://ucp.test/settings');
    }

    public function test_wrong_code_closes_the_session(): void
    {
        $member = $this->playWithCode('Wrong_Player');
        $this->post('/settings/code/off', ['offcode' => '1'])->assertRedirect('http://ucp.test/login')->assertSessionHas('error');
        $this->get('/user')->assertRedirect();
        $this->assertSame('9876', $member->fresh()->code);
    }

    public function test_code_is_not_changed_without_a_letter(): void
    {
        $member = $this->member('Letter_Player');
        $this->play($member);
        Mail::shouldReceive('to')->andThrow(new RuntimeException('no mail'));
        $this->post('/settings/code/on')->assertSessionHas('result.0', 'danger');
        $this->assertSame('', $member->fresh()->code);
        $this->get('/user')->assertOk();
    }

    public function test_privacy(): void
    {
        $member = $this->member('Private_Player');
        $this->play($member);
        foreach (['0', '3', 'x', ''] as $value) {
            $this->post('/settings/privacy', ['select' => $value])->assertSessionHas('result.0', 'danger');
        }
        $this->post('/settings/privacy', ['select' => '2'])->assertSessionHas('result.0', 'success');
        $this->assertSame(2, $member->fresh()->profile_setup);
        $this->post('/settings/privacy', ['select' => '2'])->assertSessionHas('result.0', 'success');
        $this->post('/settings/privacy', ['select' => '1']);
        $this->assertSame(1, $member->fresh()->profile_setup);
    }

    public function test_code_reset(): void
    {
        $member = $this->playWithCode('Reset_Player');
        $this->post('/logout');

        // The password is enough to ask, the code is not needed
        $this->play($member)->get('/forgot')->assertOk();
        $this->post('/forgot')->assertSee('отправлено сообщение с ссылкой');
        $link = $this->link($member);
        $this->assertStringStartsWith('http://ucp.test/confirm/', $link);
        $this->assertDatabaseMissing('confirm_link', ['c_hash' => basename($link)]);

        $this->get('/confirm/wrong')->assertSee('Ссылка неверная');
        $stranger = $this->member('Other_Player', ['code' => '1']);
        $this->play($stranger)->get($link)->assertSee('недавно изменилась');
        $this->assertSame('9876', $member->fresh()->code);

        $this->play($member)->get($link)->assertSee('отправлен новый код');
        $code = $member->fresh()->code;
        $this->assertNotSame('9876', $code);
        $this->get($link)->assertSee('Ссылка неверная');
        $this->assertSame($code, $member->fresh()->code);
        $this->get('/user')->assertRedirect('http://ucp.test/login');
        $this->play($member)->post('/login/code', ['code' => $code])->assertRedirect('http://ucp.test/user');
    }

    public function test_old_link_does_not_work(): void
    {
        $member = $this->playWithCode('Late_Player');
        $this->post('/forgot');
        $link = $this->link($member);
        DB::table('confirm_link')->where('c_id', $member->member_id)->update(['c_time' => time() - 3601]);
        $this->get($link)->assertSee('устарела');
        $this->assertSame('9876', $member->fresh()->code);

        for ($i = 0; $i < 2; $i++) {
            $this->post('/forgot')->assertSee('отправлено');
        }
        $this->post('/forgot')->assertSee('уже запросили');
    }

    public function test_changed_email_waits(): void
    {
        $member = $this->playWithCode('Email_Player');
        $this->post('/forgot');
        $link = $this->link($member);
        DB::table('members')->where('member_id', $member->member_id)->update(['email' => 'thief@example.com']);

        $this->get($link)->assertSee('недавно изменилась');
        $this->post('/forgot')->assertSee('будет доступен');
        $this->assertSame('9876', $member->fresh()->code);
        Mail::assertSent(Letter::class, fn (Letter $letter) => $letter->hasTo($member->email) && $letter->title === 'Почта аккаунта изменилась');
        Mail::assertNotSent(Letter::class, fn (Letter $letter) => $letter->hasTo('thief@example.com'));

        DB::table('site_emails')->where('member_id', $member->member_id)->update(['since' => time() - 259201]);
        $this->post('/forgot')->assertSee('отправлено');
    }

    public function test_history_shows_only_own_logins(): void
    {
        $member = $this->member('History_Player');
        $this->row('smember_log', ['userid' => $member->member_id, 'name' => $member->name, 'browser' => '<b>0.3.7', 'ip' => '10.1.2.3', 'time' => 1700000000]);
        $this->row('smember_log', ['userid' => $member->member_id + 1000, 'name' => 'x', 'ip' => '10.9.9.9', 'time' => 1700000000]);
        $this->play($member)->get('/settings')->assertSee('10.1.2.3')->assertSee('<b>0.3.7')->assertDontSee('10.9.9.9');
    }

    public function test_forum_login_is_shared(): void
    {
        config(['raknet.forum_cookie_domain' => '.raknet.test', 'raknet.forum_url' => 'https://forum.raknet.test']);
        DB::table('core_sys_conf_settings')->where('conf_key', 'cookie_id')->update(['conf_value' => 'ipb_']);
        $member = $this->member('Shared_Player', ['member_login_key_expire' => time() + 1000]);
        $this->row('sessions', ['id' => 'guest', 'member_id' => 0, 'ip_address' => '127.0.0.1']);
        $this->row('sessions', ['id' => 'other', 'member_id' => 0, 'ip_address' => '10.0.0.1']);

        $response = $this->post('/login', ['login' => $member->name, 'password' => self::PASSWORD, 'remember' => 1]);
        $key = $response->getCookie('ipb_pass_hash', false);
        $this->assertSame($member->member_login_key, $key->getValue());
        $this->assertSame((string) $member->member_id, $response->getCookie('ipb_member_id', false)->getValue());
        $this->assertTrue($key->isHttpOnly() && $key->isSecure() && $key->getDomain() === '.raknet.test' && $key->getExpiresTime() > time());
        $this->assertDatabaseMissing('sessions', ['id' => 'guest']);
        $this->assertDatabaseHas('sessions', ['id' => 'other']);

        $this->row('sessions', ['id' => 'entered', 'member_id' => $member->member_id, 'ip_address' => '127.0.0.1']);
        $this->assertSame('0', $this->post('/logout')->getCookie('ipb_pass_hash', false)->getValue());
        $this->assertDatabaseMissing('sessions', ['id' => 'entered']);
    }

    public function test_forum_login_needs_a_fresh_key_and_the_code(): void
    {
        config(['raknet.forum_cookie_domain' => '.raknet.test']);
        $online = $this->member('Expired_Player', ['Online' => 1]);
        $this->assertNull($this->post('/login', ['login' => $online->name, 'password' => self::PASSWORD])->getCookie('pass_hash', false));
        $this->assertSame($online->member_login_key, $online->fresh()->member_login_key);

        $member = $this->member('Coded_Player', ['code' => '5']);
        $this->flushSession();
        $this->app['cookie']->flushQueuedCookies();
        $this->assertNull($this->post('/login', ['login' => $member->name, 'password' => self::PASSWORD])->getCookie('pass_hash', false));
        $cookie = $this->post('/login/code', ['code' => '5'])->getCookie('pass_hash', false);
        $this->assertSame($member->fresh()->member_login_key, $cookie->getValue());
        $this->assertNotSame($member->member_login_key, $cookie->getValue());
        $this->assertSame(0, $cookie->getExpiresTime());
    }
}
