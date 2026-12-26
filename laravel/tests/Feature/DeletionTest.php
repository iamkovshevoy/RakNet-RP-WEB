<?php

namespace Tests\Feature;

use App\Mail\Letter;
use App\Models\Member;
use App\Services\ForumProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Mockery\MockInterface;
use Tests\TestCase;

/** The code of the forum is replaced here: the real deletion is compared with the old panel by hand, see forum-bridge/README.md */
class DeletionTest extends TestCase
{
    private function forum(int $times, ?string $error = null, bool $deletes = true): void
    {
        $this->mock(ForumProcess::class, function (MockInterface $mock) use ($times, $error, $deletes) {
            $mock->shouldReceive('ready')->andReturn(true);
            $mock->shouldReceive('deleteMember')->times($times)->andReturnUsing(function (int $id) use ($error, $deletes) {
                if ($deletes) {
                    Member::where('member_id', $id)->delete();
                }

                return $error;
            });
        });
    }

    private function send(Member $target, array $fields = [])
    {
        $this->get("/param/del/{$target->member_id}");

        return $this->post("/param/del/{$target->member_id}", $fields + ['key' => session("deletion.{$target->member_id}"), 'confirm' => $target->name, 'code' => '4321']);
    }

    public function test_account_is_deleted_once_with_a_record_and_a_letter(): void
    {
        Mail::fake();
        $this->forum(1);
        $admin = $this->admin();
        $target = $this->member('Delete_Me', ['Cash' => 77]);
        $this->row('house', ['Owned' => $target->member_id]);

        $this->enter($admin)->post('/param/del', ['search' => 'elete_m'])->assertSee('Delete_Me');
        $key = $this->get("/param/del/{$target->member_id}")->assertSee('Удалить навсегда') ? session("deletion.{$target->member_id}") : '';
        $fields = ['key' => $key, 'confirm' => 'Delete_Me', 'code' => '4321'];
        $this->post("/param/del/{$target->member_id}", $fields)->assertSee('Аккаунт Delete_Me')->assertSee('Последние удаления');
        $this->post("/param/del/{$target->member_id}", $fields)->assertSee('Форма устарела');

        $note = DB::table('admin_logs')->where('do', 'delete_account')->where('member_id', $admin->member_id)->sole()->note;
        $this->assertStringStartsWith("Test_Admin удалил аккаунт Delete_Me (№ {$target->member_id}). Дома: ", $note);
        $this->assertStringContainsString('Деньги: 77 / 0.', $note);
        Mail::assertSent(Letter::class, fn (Letter $letter) => $letter->hasTo('owner@example.com') && $letter->lines === [$note]);
    }

    public function test_form_needs_the_key_the_nick_and_the_code(): void
    {
        $this->forum(0);
        $target = $this->member('Delete_Me');
        $this->enter($this->admin());
        $this->send($target, ['key' => 'other'])->assertSee('Форма устарела');
        $this->send($target, ['key' => ['x']])->assertSee('Форма устарела');
        $this->send($target, ['confirm' => 'delete_me'])->assertSee('Ник введён неверно');
        for ($i = 0; $i < 5; $i++) {
            $this->send($target, ['code' => '1111'])->assertSee('Код безопасности введён неверно');
        }
        $this->send($target)->assertSee('Слишком много неверных кодов');
        $this->assertNotNull($target->fresh());
    }

    public function test_protected_accounts_are_refused(): void
    {
        $this->forum(0);
        $admin = $this->admin();
        $this->enter($admin);
        $cases = [
            'Нельзя удалить собственный аккаунт' => $admin,
            'Нельзя удалить администратора своего' => $this->admin(6, 'Same_Level'),
            'У игрока есть доступ в админку форума' => $this->member('Forum_Admin', ['member_group_id' => 4]),
            'Игрок сейчас в игре' => $this->member('In_Game', ['Online' => 1]),
        ];
        foreach ($cases as $reason => $target) {
            $this->get("/param/del/{$target->member_id}")->assertSee($reason)->assertDontSee('Удалить навсегда');
            $this->withSession(["deletion.{$target->member_id}" => 'key']);
            $this->post("/param/del/{$target->member_id}", ['key' => 'key', 'confirm' => $target->name, 'code' => '4321'])->assertSee($reason);
            $this->assertNotNull($target->fresh());
        }
        $this->get('/param/del/99999999')->assertSee('Аккаунт не найден');
    }

    public function test_day_limit(): void
    {
        $this->forum(0);
        $admin = $this->admin();
        for ($i = 0; $i < 10; $i++) {
            $this->row('admin_logs', ['member_id' => $admin->member_id, 'do' => 'delete_account', 'ctime' => time() - 100, 'note' => 'x']);
        }
        $this->enter($admin)->send($this->member('Delete_Me'))->assertSee('не больше 10');
    }

    public function test_failure_of_the_forum_leaves_a_trace(): void
    {
        Mail::fake();
        $this->forum(1, 'broken', false);
        $admin = $this->admin();
        $this->enter($admin)->send($this->member('Delete_Me'))->assertSee('Удаление прервано')->assertDontSee('broken');
        $this->assertStringContainsString('начал удалять', DB::table('admin_logs')->where('do', 'delete_account')->where('member_id', $admin->member_id)->sole()->note);
        Mail::assertNotSent(Letter::class, fn (Letter $letter) => $letter->hasTo('owner@example.com'));
    }

    public function test_deletion_is_off_without_the_forum(): void
    {
        $this->enter($this->admin())->send($this->member('Delete_Me'))->assertSee('не указана папка форума');
    }
}
