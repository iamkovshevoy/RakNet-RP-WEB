<?php

namespace Tests;

use App\Models\Member;
use App\Support\ForumPassword;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    protected const PASSWORD = 'Secret-pass1';

    /** @var array<string, array<string, mixed>> */
    private static array $empty = [];

    /** @var array<int, int> */
    private array $bans = [];

    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $database = $app['config']['database.connections.'.$app['config']['database.default']];
        if ($database['database'] !== 'raknet_laravel_test' || $database['host'] !== '127.0.0.1' || ! empty($database['url'])) {
            throw new RuntimeException('Tests work only with the local database raknet_laravel_test.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        // The tests do not need the files built by npm
        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        // MyISAM: a transaction does not cancel these rows
        if ($this->bans) {
            DB::table('banlog')->whereIn('id', $this->bans)->delete();
        }
        parent::tearDown();
    }

    /** Adds a row and fills the columns that have no default value */
    protected function row(string $table, array $values): int
    {
        self::$empty[$table] ??= DB::table('information_schema.COLUMNS')->where('TABLE_SCHEMA', DB::getDatabaseName())->where('TABLE_NAME', $table)
            ->where('IS_NULLABLE', 'NO')->whereNull('COLUMN_DEFAULT')->where('EXTRA', '')
            ->pluck('DATA_TYPE', 'COLUMN_NAME')->map(fn (string $type) => str_contains($type, 'char') || str_contains($type, 'text') ? '' : 0)->all();

        return DB::table($table)->insertGetId($values + self::$empty[$table]);
    }

    protected function member(string $name, array $values = []): Member
    {
        $id = $this->row('members', $values + [
            'name' => $name,
            'members_display_name' => $name,
            'members_l_username' => strtolower($name),
            'members_l_display_name' => strtolower($name),
            'members_pass_salt' => 'ab$1x',
            'members_pass_bcrypt' => password_hash(ForumPassword::compile('ab$1x', ForumPassword::clean(self::PASSWORD)), PASSWORD_BCRYPT, ['cost' => 4]),
            'member_login_key' => bin2hex(random_bytes(16)),
            'member_group_id' => 3,
            'email' => strtolower($name).'@example.com',
            'code' => '',
        ]);

        return Member::findOrFail($id);
    }

    protected function admin(int $level = 6, string $name = 'Test_Admin', array $values = []): Member
    {
        return $this->member($name, $values + ['Admin' => $level, 'code' => '4321', 'member_group_id' => 7]);
    }

    protected function ban(array $values): int
    {
        return $this->bans[] = $this->row('banlog', $values);
    }

    /** Goes the whole way: the password, the letter, the security code */
    protected function enter(Member $admin): static
    {
        $this->post('/login', ['nick' => $admin->name, 'password' => self::PASSWORD])->assertRedirect('/login/code');
        $this->get('/login/code')->assertOk();
        $this->post('/login/code', ['letter' => session('panel.letter')['code'], 'code' => $admin->code])->assertRedirect('/');

        return $this;
    }
}
