<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Profile;
use App\Services\ForumTopics;
use Illuminate\Support\Facades\DB;
use Tests\CabinetTestCase;

/** Pages of the cabinet: the login, profiles, friends, lists and biographies */
class CabinetTest extends CabinetTestCase
{
    private const SCRIPT = '<script>alert(1)</script>{{ 7*7 }}';

    private function biography(Member $member, array $values = []): void
    {
        $this->row('profile_portal', $values + ['pp_member_id' => $member->member_id, 'pp_about_me' => 'About', 'pp_moderators_confirm' => Profile::APPROVED]);
    }

    public function test_sites_are_apart(): void
    {
        $this->get('/param/del')->assertNotFound();
        $this->get('http://admin.test/friends')->assertNotFound();
        $this->get('http://other.test/')->assertNotFound();

        $admin = $this->admin(8, 'Site_Admin', ['code' => '']);
        $this->play($admin)->get('/user')->assertOk();
        $this->get('http://admin.test/')->assertRedirect('http://admin.test/login');
    }

    public function test_guest_pages(): void
    {
        $player = $this->member('Guest_View', ['Pnumber' => 1234567]);
        foreach (['/', '/login', '/info/start', '/info/online', '/info/fuel', '/info/bussines', '/info/house', '/map/azs', '/map/biz', '/map/house', '/top/rich', '/top/level', '/bio', '/search', "/user/view/{$player->member_id}"] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['/user', '/user/view', '/friends', '/login/code'] as $url) {
            $this->get($url)->assertRedirect('http://ucp.test/login');
        }
        $this->post('/bio/like/1')->assertRedirect('http://ucp.test/login');
        $this->get('/user/view/999999999')->assertNotFound();
        $this->get('/bio/view/999999999')->assertNotFound();
        $this->get('/info/other')->assertNotFound();
    }

    public function test_login_without_a_code(): void
    {
        $member = $this->member('Simple_Player');
        $this->post('/login', ['login' => 'Simple_Player', 'password' => 'wrong'])->assertRedirect('http://ucp.test/login')->assertSessionHas('error', 'Неверный ник или пароль');
        $this->post('/login', ['login' => 'No_Such', 'password' => 'wrong'])->assertSessionHas('error', 'Неверный ник или пароль');
        $this->get('/user')->assertRedirect();
        $this->post('/login', ['login' => ' simple_PLAYER ', 'password' => self::PASSWORD])->assertRedirect('http://ucp.test/user');
        $this->get('/user')->assertOk()->assertSee('Simple_Player');

        DB::table('members')->where('member_id', $member->member_id)->update(['members_pass_bcrypt' => 'changed']);
        $this->get('/user')->assertRedirect('http://ucp.test/login');
    }

    public function test_login_with_a_code(): void
    {
        $member = $this->member('Code_Player', ['code' => '9876']);
        $this->play($member)->get('/user')->assertRedirect('http://ucp.test/login');
        $this->get('/login')->assertRedirect('http://ucp.test/login/code');
        $this->get('/')->assertOk()->assertDontSee('/friends');
        $this->get('/login/code')->assertOk()->assertSee('Code_Player')->assertDontSee('9876');

        // One attempt per login
        $this->post('/login/code', ['code' => '1111'])->assertRedirect('http://ucp.test/login')->assertSessionHas('error');
        $this->post('/login/code', ['code' => '9876'])->assertRedirect('http://ucp.test/login');
        $this->get('/user')->assertRedirect();

        $this->play($member)->post('/login/code', ['code' => '9876'])->assertRedirect('http://ucp.test/user');
        $this->get('/user')->assertOk();
        $this->assertDatabaseHas('site_emails', ['member_id' => $member->member_id, 'email' => $member->email, 'since' => 0]);
        DB::table('members')->where('member_id', $member->member_id)->update(['code' => '1']);
        $this->get('/user')->assertRedirect();
    }

    public function test_wrong_codes_are_limited(): void
    {
        $member = $this->member('Limit_Player', ['code' => '9876']);
        for ($i = 0; $i < 5; $i++) {
            $this->play($member)->post('/login/code', ['code' => '0']);
        }
        $this->play($member)->post('/login/code', ['code' => '9876'])->assertSessionHas('error', 'Слишком много неверных кодов. Повторите через 15 минут');
        $this->get('/user')->assertRedirect();
    }

    public function test_remembered_browser(): void
    {
        $member = $this->member('Memory_Player');
        $response = $this->post('/login', ['login' => $member->name, 'password' => self::PASSWORD, 'remember' => 1]);
        $this->assertTrue($response->getCookie('raknet_remember', false)->isHttpOnly());
        $value = $response->getCookie('raknet_remember')->getValue();

        $this->flushSession();
        $this->get('/user')->assertRedirect();
        $this->flushSession();
        $this->withCookie('raknet_remember', $value)->get('/user')->assertOk()->assertSee('Memory_Player');

        // The security code is asked in every session
        $this->flushSession();
        DB::table('members')->where('member_id', $member->member_id)->update(['code' => '55']);
        $this->withCookie('raknet_remember', $value)->get('/user')->assertRedirect('http://ucp.test/login');
        $this->withCookie('raknet_remember', $value)->get('/login')->assertRedirect('http://ucp.test/login/code');
        $this->withCookie('raknet_remember', $value)->post('/login/code', ['code' => '1'])->assertCookieExpired('raknet_remember');

        DB::table('members')->where('member_id', $member->member_id)->update(['code' => '', 'members_pass_bcrypt' => 'changed']);
        $this->flushSession();
        $this->withCookie('raknet_remember', $value)->get('/user')->assertRedirect();
        $this->play($this->member('Leave_Player'), true)->post('/logout')->assertCookieExpired('raknet_remember');
        $this->get('/friends')->assertRedirect();
    }

    public function test_forged_cookie_does_not_work(): void
    {
        $member = $this->member('Forged_Player');
        $value = $this->post('/login', ['login' => $member->name, 'password' => self::PASSWORD, 'remember' => 1])->getCookie('raknet_remember')->getValue();
        $this->flushSession();
        $this->withUnencryptedCookie('raknet_remember', $value)->get('/user')->assertRedirect('http://ucp.test/login');
    }

    public function test_profile_of_another_player_hides_private_data(): void
    {
        $values = ['Cash' => 7654321, 'Bank' => 1234567, 'Level' => 12, 'Exp' => 5, 'Member' => 11, 'Rank' => 11, 'Job' => 4, 'Pnumber' => 7777777, 'Italy' => 5000];
        $owner = $this->member('Rich_Agent', $values);
        $this->row('vehicles_player', ['Owned' => $owner->member_id, 'Model' => 411, 'Probeg' => 12.7, 'vDate' => 1700000000]);
        $url = "/user/view/{$owner->member_id}";

        $this->get($url)->assertOk()->assertSee('Дальнобойщик')->assertSee('7777777')->assertSee('Infernus')
            ->assertDontSee('7,654,321')->assertDontSee('FBI')->assertDontSee($owner->email)->assertDontSee('EXP');
        $this->play($owner)->get($url)->assertSee('$ 7,654,321 / $ 1,234,567')->assertSee('Директор FBI')->assertSee('12 (5/52 EXP)');

        DB::table('members')->where('member_id', $owner->member_id)->update(['profile_setup' => 2]);
        $this->get($url)->assertSee('Infernus');
        $this->post('/logout');
        $this->get($url)->assertSee('запретил просматривать')->assertDontSee('Infernus');
    }

    public function test_biography(): void
    {
        $author = $this->member('Bio_Author');
        $this->biography($author, ['pp_about_me' => '<b>Story</b>'.self::SCRIPT, 'pp_moderators_id' => $this->admin(1, 'Bio_Judge')->member_id]);
        $url = "/bio/view/{$author->member_id}";

        $this->get('/bio')->assertSee('Bio_Author');
        foreach ([$url, "/user/view/{$author->member_id}"] as $page) {
            $this->get($page)->assertOk()->assertSee('<b>Story</b>'.self::SCRIPT)->assertDontSee(self::SCRIPT, false)->assertDontSee('allow-scripts');
        }
        $this->get($url)->assertSee('Одобрил')->assertSee('Bio_Judge')->assertDontSee('id="like"', false);

        $this->play($this->member('Bio_Reader'))->get($url)->assertSee('id="like"', false);
        $likes = fn () => $this->get('/bio')->viewData('biographies')->firstWhere('member_id', $author->member_id)->likes;
        $this->assertSame(0, $likes());
        $this->post("/bio/like/{$author->member_id}")->assertOk()->assertSee('Мне нравится 1');
        $this->assertSame(1, $likes(), 'the list must not wait until its cache is over');
        $this->post("/bio/like/{$author->member_id}")->assertSee('уже ставили');
        $this->get($url)->assertDontSee('id="like"', false);
        $this->assertSame(1, DB::table('likes')->where('pp_member_id', $author->member_id)->count());

        DB::table('profile_portal')->where('pp_member_id', $author->member_id)->update(['pp_moderators_confirm' => Profile::RETURNED, 'pp_check_reason' => 1, 'pp_mod_reason' => self::SCRIPT]);
        $this->get($url)->assertNotFound();
        $this->post("/bio/like/{$author->member_id}")->assertNotFound();
        $this->play($author)->get($url)->assertOk();
        $this->get('/user')->assertSee('отклонена на изменение модератором по причине: '.self::SCRIPT)->assertDontSee(self::SCRIPT, false);
        $this->get('/user')->assertDontSee('отклонена');
    }

    public function test_friends_and_search(): void
    {
        $player = $this->member('Has_Friend');
        $friend = $this->member('Best_Friend', ['Pnumber' => 5554443, 'Online' => 1, 'Member' => 4, 'Rank' => 13]);
        $this->row('profile_friends', ['friends_member_id' => $player->member_id, 'friends_friend_id' => $friend->member_id]);

        $this->play($player)->get('/friends')->assertSee('Best_Friend')->assertSee('5554443')->assertSee('Полковник')->assertSee('ONLINE');
        $this->post('/friends/search', ['name' => 'EST_fr'])->assertOk()->assertSee('Best_Friend')->assertDontSee('5554443')->assertDontSee('Has_Friend');
        foreach (['ab', '%%%%', 'я😀я', ['x']] as $name) {
            $this->post('/friends/search', ['name' => $name])->assertOk()->assertDontSee('Best_Friend');
        }
        $this->get('/search?name=est_fri')->assertSee('Best_Friend')->assertDontSee('Has_Friend');
        foreach (['?name=ab', '?name=%25%25%25', '?name[]=best', '?name=%F0%9F%98%80'] as $query) {
            $this->get("/search{$query}")->assertOk()->assertDontSee('Best_Friend');
        }
        for ($i = 0; $i < 60; $i++) {
            $this->row('site_attempts', ['kind' => 'search_ip', 'who' => '127.0.0.1', 'time' => time()]);
        }
        $this->get('/search?name=est_fri')->assertSee('Слишком много запросов')->assertDontSee('Best_Friend');
    }

    public function test_lists(): void
    {
        $rich = $this->member('Top_Player', ['Cash' => 2000000000, 'Level' => 30000, 'Online' => 1, 'Job' => 1]);
        $this->admin(1, 'Top_Admin', ['Cash' => 2100000000, 'Level' => 30001]);
        $this->row('smember_log', ['userid' => $rich->member_id, 'time' => 1700000000]);

        $this->get('/top/rich')->assertSee('Top_Player')->assertSee('2,000,000,000')->assertDontSee('Top_Admin');
        $this->get('/top/level')->assertSee('30000')->assertSee('15.11.2023 в 01:13')->assertDontSee('Top_Admin');
        $this->get('/info/online')->assertSee('Top_Player')->assertSee('Водитель автобуса');
        $this->get('/')->assertSee('Водителей автобуса');
    }

    public function test_maps(): void
    {
        $owner = $this->member('Map_Owner');
        $business = DB::table('bizzes')->where('Klass', 5)->value('ID');
        DB::table('bizzes')->where('ID', $business)->update(['Owned' => $owner->member_id, 'Message' => '</script><b>x']);

        $marks = $this->get('/map/biz')->assertDontSee('</script><b>x', false)->assertDontSee('Map_Owner')->viewData('marks');
        $mark = $marks->firstWhere('title', "Бизнес - Ферма - № {$business}");
        $this->assertSame('За 1 ящик урожая', $mark->lines[1][0]);
        $this->assertCount(DB::table('house')->count(), $this->get('/map/house')->viewData('marks'));
        $this->get('/map/other')->assertNotFound();
        $this->get('http://admin.test/map/biz')->assertRedirect('http://admin.test/login');
    }

    public function test_home_shows_only_open_topics(): void
    {
        $forum = function (int $parent, string $view, string $read, array $values = []): int {
            $id = $this->row('forums', $values + ['name' => 'x', 'parent_id' => $parent, 'can_view_others' => 1, 'min_posts_view' => 0]);
            $this->row('permission_index', ['app' => 'forums', 'perm_type' => 'forum', 'perm_type_id' => $id, 'perm_view' => $view, 'perm_2' => $read]);
            $this->row('topics', ['title' => "Topic{$id} &lt;b&gt;", 'forum_id' => $id, 'approved' => 1, 'state' => 'open', 'last_post' => 2000000000 + $id]);

            return $id;
        };
        $open = $forum(-1, '*', '*');
        $closed = $forum(-1, ',4,', '*');
        $hidden = [$closed, $forum($open, '*', ''), $forum($closed, '*', '*'), $forum($open, '*', '*', ['password' => 'x'])];
        $titles = app(ForumTopics::class)->latest(50)->pluck('title');

        $this->assertContains("Topic{$open} &lt;b&gt;", $titles);
        foreach ($hidden as $id) {
            $this->assertNotContains("Topic{$id} &lt;b&gt;", $titles);
        }
        $this->get('/')->assertSee("Topic{$open} &lt;b&gt;", false)->assertDontSee('&amp;lt;', false);
    }
}
