<?php

namespace Tests\Feature;

use App\Mail\Letter;
use App\Support\ForumPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** The login of the panel: passwords, codes, limits and the end of the login */
class LoginTest extends TestCase
{
    public function test_guest_sees_only_the_login(): void
    {
        foreach (['/', '/getban/my', '/getban/all', '/bio', '/bio/edit/1', '/user/view', '/user/view/1', '/getinfo/biz', '/param/del', '/param/del/1', '/login/code'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        foreach (['/bio/edit/1', '/user/search', '/param/del', '/param/del/1'] as $url) {
            $this->post($url)->assertRedirect('/login');
            $this->post($url, [], ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
        }
    }

    public function test_full_entrance(): void
    {
        Mail::fake();
        $admin = $this->admin(1);
        $this->enter($admin)->get('/')->assertOk()->assertSee('Test_Admin')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        Mail::assertSent(Letter::class, fn (Letter $letter) => $letter->hasTo('test_admin@example.com'));
        $this->assertDatabaseHas('admin_logs', ['member_id' => $admin->member_id, 'do' => 'panel_login']);
        $this->post('/logout')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');
    }

    public function test_password_with_special_symbols(): void
    {
        foreach (['p&<>"\'$!\\1', '  Пароль 7'] as $number => $password) {
            $this->admin(1, "Special_{$number}", ['members_pass_bcrypt' => password_hash(ForumPassword::compile('ab$1x', ForumPassword::clean($password)), PASSWORD_BCRYPT, ['cost' => 4])]);
            $this->post('/login', ['nick' => "Special_{$number}", 'password' => $password])->assertRedirect('/login/code');
        }
    }

    public function test_account_with_the_old_hash_enters_and_is_not_changed(): void
    {
        $hash = ForumPassword::compile('ab$1x', ForumPassword::clean(self::PASSWORD));
        $admin = $this->admin(1, 'Old_Hash', ['members_pass_bcrypt' => '', 'members_pass_hash' => $hash]);
        $this->enter($admin);
        $this->assertSame('', $admin->fresh()->members_pass_bcrypt);
    }

    public function test_player_and_unknown_nick_get_the_same_answer(): void
    {
        $this->member('Just_Player');
        $this->admin();
        foreach ([['Just_Player', self::PASSWORD], ['Nobody_Here', self::PASSWORD], ['Test_Admin', 'wrong'], ['Смайл😀', self::PASSWORD]] as [$nick, $password]) {
            $this->post('/login', ['nick' => $nick, 'password' => $password])->assertRedirect('/login')->assertSessionHas('error', 'Неверный ник или пароль');
        }
        $this->post('/login', ['nick' => ['a'], 'password' => 'b'])->assertSessionHas('error', 'Введите ник и пароль');
    }

    public function test_password_attempts_are_limited(): void
    {
        $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['nick' => 'Test_Admin', 'password' => 'wrong']);
        }
        $this->post('/login', ['nick' => 'Test_Admin', 'password' => self::PASSWORD])->assertSessionHas('error', 'Слишком много попыток. Повторите через 15 минут');
        $this->travel(16)->minutes();
        DB::table('site_attempts')->update(['time' => time() - 960]);
        $this->post('/login', ['nick' => 'Test_Admin', 'password' => self::PASSWORD])->assertRedirect('/login/code');
    }

    public function test_wrong_code_ends_the_login_and_is_limited(): void
    {
        $admin = $this->admin();
        for ($i = 0; $i < 6; $i++) {
            DB::table('site_attempts')->where('kind', 'admin_letter')->delete();
            $this->post('/login', ['nick' => $admin->name, 'password' => self::PASSWORD]);
            $this->get('/login/code')->assertOk();
            $letter = session('panel.letter')['code'];
            $this->post('/login/code', ['letter' => $letter, 'code' => $i < 5 ? '0000' : '4321'])->assertRedirect('/login')
                ->assertSessionHas('error', $i < 5 ? 'Неверный код с почты или код безопасности. Войдите ещё раз' : 'Слишком много неверных кодов. Повторите через 15 минут');
            $this->get('/login/code')->assertRedirect('/login');
        }
    }

    public function test_letter_is_needed_and_is_not_sent_twice_a_minute(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $this->post('/login', ['nick' => $admin->name, 'password' => self::PASSWORD]);
        $this->post('/login/code', ['letter' => '', 'code' => '4321'])->assertRedirect('/login/code');
        $this->get('/login/code')->assertSee('Код отправлен');
        $this->get('/login/code');
        $this->post('/login', ['nick' => $admin->name, 'password' => self::PASSWORD]);
        $this->get('/login/code')->assertSee('Письмо с кодом уже отправлено');
        Mail::assertSentCount(1);
    }

    public function test_administrator_without_the_security_code_cannot_enter(): void
    {
        Mail::fake();
        $this->admin(6, 'No_Code', ['code' => '']);
        $this->post('/login', ['nick' => 'No_Code', 'password' => self::PASSWORD]);
        $this->get('/login/code')->assertSee('Для входа нужен код безопасности');
        Mail::assertNothingSent();
        $this->post('/login/code', ['letter' => '000000', 'code' => '0'])->assertRedirect('/login');
    }

    public function test_entrance_ends_after_a_pause_and_after_eight_hours(): void
    {
        $this->enter($this->admin());
        $entered = session('panel.admin');
        $this->withSession(['panel.admin' => ['last' => time() - 1801] + $entered])->get('/')->assertRedirect('/login');
        $this->withSession(['panel.admin' => ['start' => time() - 28801] + $entered])->get('/')->assertRedirect('/login');
        $this->withSession(['panel.admin' => $entered])->get('/')->assertOk();
    }

    public function test_entrance_ends_when_the_account_changes(): void
    {
        $admin = $this->admin();
        $this->enter($admin);
        $entered = session('panel.admin');
        foreach (['code' => '9999', 'member_login_key' => 'other', 'members_pass_bcrypt' => 'other', 'Admin' => 0] as $column => $value) {
            $before = $admin->fresh()->getAttribute($column);
            $admin->newQuery()->where('member_id', $admin->member_id)->update([$column => $value]);
            $this->withSession(['panel.admin' => $entered])->get('/')->assertRedirect('/login');
            $admin->newQuery()->where('member_id', $admin->member_id)->update([$column => $before]);
        }
        $this->withSession(['panel.admin' => $entered])->get('/')->assertOk();
    }
}
