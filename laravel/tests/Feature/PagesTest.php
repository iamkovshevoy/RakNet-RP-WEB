<?php

namespace Tests\Feature;

use App\Models\Profile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Pages of the panel */
class PagesTest extends TestCase
{
    private const SCRIPT = '<script>alert(1)</script>{{ 7*7 }}';

    public function test_first_level_opens_everything_except_the_deletion(): void
    {
        $this->enter($this->admin(1));
        foreach (['/', '/getban/my', '/getban/all', '/bio', '/user/view', '/getinfo/biz', '/getinfo/azs', '/getinfo/house'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/')->assertDontSee('Удаление аккаунтов');
        $this->get('/param/del')->assertForbidden()->assertSee('с 6 уровня');
        $this->post('/param/del/1')->assertForbidden();
        $this->get('/getinfo/other')->assertNotFound();
    }

    public function test_home_lists_staff(): void
    {
        $this->member('Some_Leader', ['Leader' => 11, 'date' => 7200, 'Online' => 1]);
        $this->enter($this->admin(1))->get('/')->assertSee('Some_Leader')->assertSee('FBI')->assertSee('2 ч.')->assertSee('Сейчас в игре: '.DB::table('members')->where('Online', 1)->count());
    }

    public function test_bans(): void
    {
        $admin = $this->admin(1);
        $player = $this->member('Banned_Player');
        $this->ban(['aid' => $admin->member_id, 'tid' => $player->member_id, 'bdate' => 1700000000, 'udate' => 1800000000, 'reason' => self::SCRIPT, 'ip' => '10.0.0.1']);
        $this->ban(['aid' => 0, 'tid' => 99999999, 'bdate' => 1700000000, 'udate' => 1800000000, 'reason' => 'gone', 'ip' => '10.0.0.2']);

        $this->enter($admin)->get('/getban/all')->assertSee('Banned_Player - '.$player->member_id)->assertSee('DELETED - 99999999')->assertSee(self::SCRIPT)->assertDontSee(self::SCRIPT, false);
        $this->get('/getban/all/nned_pl')->assertSee('Banned_Player')->assertDontSee('99999999');
        $this->get('/getban/all/-/2')->assertDontSee('Banned_Player - ')->assertSee('Новее');
        $this->get('/getban/my')->assertSee('Banned_Player - '.$player->member_id)->assertSee(self::SCRIPT)->assertDontSee(self::SCRIPT, false)->assertDontSee('10.0.0.2');
    }

    public function test_search_and_profile(): void
    {
        $admin = $this->admin(1);
        $item = DB::table('inventar')->where('id', '>', 0)->where('realobjekt', '<>', 19374)->first();
        $player = $this->member('Find_Me', ['Cash' => 1234567, 'P5' => $item->id, 'V5' => 42, 'Japan' => 5000]);
        $this->row('house', ['Owned' => $player->member_id, 'hCash' => 7654321]);
        $this->row('vehicles_player', ['Owned' => $player->member_id, 'Model' => 411, 'Probeg' => 12.7, 'vDate' => 1700000000]);

        $this->enter($admin);
        $this->post('/user/search', ['name' => 'ind_m', 'userid' => ''])->assertSee('Find_Me');
        $this->post('/user/search', ['name' => '', 'userid' => (string) $player->member_id])->assertSee('Find_Me');
        $this->post('/user/search', ['name' => 'find%me'])->assertDontSee('Find_Me');
        foreach ([['name' => 'я😀'], ['name' => ['x']], []] as $fields) {
            $this->post('/user/search', $fields)->assertOk()->assertDontSee('Find_Me');
        }
        $this->get("/user/view/{$player->member_id}")->assertOk()->assertSee('$ 1,234,567')->assertSee('$ 7,654,321')->assertSee('Infernus')->assertSee('12 км.')->assertSee('Остаток: 42 шт.');
        $this->assertDatabaseHas('admin_logs', ['member_id' => $admin->member_id, 'do' => 'panel_view']);
        $this->get('/user/view/99999999')->assertOk()->assertSee('не найден');
    }

    public function test_property(): void
    {
        $player = $this->member('Biz_Owner');
        $this->row('bizzes', ['Owned' => $player->member_id, 'Message' => '<script>1</script>']);
        $this->enter($this->admin(1))->get('/getinfo/biz')->assertSee('Biz_Owner')->assertSee('Нет владельца')->assertDontSee('<script>1</script>', false);
    }

    public function test_biography_is_shown_without_scripts_and_reviewed_once(): void
    {
        $admin = $this->admin(1);
        $player = $this->member('Bio_Player');
        $id = $player->member_id;
        $this->row('profile_portal', ['pp_member_id' => $id, 'pp_about_me' => self::SCRIPT, 'pp_moderators_confirm' => 1]);
        $other = $this->member('Bio_Other');
        $this->row('profile_portal', ['pp_member_id' => $other->member_id, 'pp_about_me' => 'text', 'pp_moderators_confirm' => 1]);

        $this->enter($admin)->get('/bio')->assertSee('Bio_Player');
        $this->get("/bio/edit/{$id}")->assertSee('<iframe sandbox srcdoc=', false)->assertDontSee(self::SCRIPT, false);
        foreach ([[[], 'Выберите действие'], [['decision' => '1'], 'Выберите действие'], [['decision' => '2'], 'Вы не заполнили'], [['decision' => ['0']], 'Выберите действие'], [['decision' => '2', 'reason' => '😀'], 'Уберите']] as [$fields, $answer]) {
            $this->post("/bio/edit/{$id}", $fields)->assertSee($answer);
        }
        $this->post("/bio/edit/{$id}", ['decision' => '2', 'reason' => 'Мало текста'])->assertSee('Заявка отклонена');
        $this->post("/bio/edit/{$id}", ['decision' => '0'])->assertSee('уже проверили');

        $profile = Profile::find($id);
        $this->assertSame([2, 'Мало текста', $admin->member_id, 1], [$profile->pp_moderators_confirm, $profile->pp_mod_reason, $profile->pp_moderators_id, $profile->pp_check_reason]);
        $this->assertSame(1, Profile::find($other->member_id)->pp_moderators_confirm);
        $this->assertDatabaseHas('admin_logs', ['member_id' => $admin->member_id, 'do' => 'panel_bio']);
        $this->get('/bio')->assertSee('Мало текста');
    }
}
