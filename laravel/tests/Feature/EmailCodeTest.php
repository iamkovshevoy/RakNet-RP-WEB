<?php

namespace Tests\Feature;

use App\Mail\Letter;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

/** Letters of the game: who may ask for them and how often */
class EmailCodeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function ask(array $changes = [], array $server = []): TestResponse
    {
        $query = $changes + ['authkey' => 'test-key', 'email' => 'new@example.com', 'code' => '1234', 'name' => 'New_Player', 'ip' => '8.8.8.8'];

        // The game does not encode anything
        return $this->call('HEAD', 'http://mail.test/mail.php?'.implode('&', array_map(fn ($name, $value) => "{$name}={$value}", array_keys($query), $query)), server: $server);
    }

    public function test_letter(): void
    {
        $this->ask(['email' => 'new+game@example.com'])->assertNoContent();
        Mail::assertSent(Letter::class, function (Letter $letter) {
            $letter->assertHasSubject('Подтверждение Email')->assertSeeInHtml('Привет, New_Player.')->assertSeeInHtml('Код подтверждения: 1234')->assertSeeInHtml('IP: 8.8.8.8');

            return $letter->hasTo('new+game@example.com');
        });
    }

    public function test_only_the_game_server(): void
    {
        $this->ask([], ['REMOTE_ADDR' => '10.0.0.6'])->assertNoContent();
        $this->ask([], ['REMOTE_ADDR' => '93.184.216.34', 'SERVER_ADDR' => '93.184.216.34'])->assertNoContent();
        $this->ask([], ['REMOTE_ADDR' => '93.184.216.34'])->assertForbidden();
        // A proxy on the same server: the real address is in the headers
        $this->ask([], ['HTTP_X_REAL_IP' => '93.184.216.34'])->assertForbidden();
        $this->ask([], ['HTTP_X_FORWARDED_FOR' => '127.0.0.1, 93.184.216.34'])->assertForbidden();
        // The header does not help a stranger
        $this->ask([], ['REMOTE_ADDR' => '93.184.216.34', 'HTTP_X_FORWARDED_FOR' => '127.0.0.1'])->assertForbidden();
        Mail::assertSentCount(2);
    }

    public function test_wrong_requests(): void
    {
        foreach ([['authkey' => 'wrong-key'], ['authkey' => ''], ['email' => 'nobody'], ['email' => 'a@b.c%0d%0aBcc:x@y.z'], ['code' => '12'], ['code' => 'abcd'], ['name' => '<b>'], ['name' => ''], ['ip' => 'x']] as $changes) {
            $this->ask($changes)->assertForbidden();
        }
        config(['raknet.letter_key' => '']);
        $this->ask(['authkey' => ''])->assertForbidden();
        $this->get('http://mail.test/')->assertNotFound();
        $this->get('http://ucp.test/mail.php')->assertNotFound();
        Mail::assertNothingSent();
    }

    public function test_a_mailbox_is_not_flooded(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->ask(['ip' => "8.8.8.{$i}"])->assertNoContent();
        }
        $this->ask(['email' => 'NEW@example.com', 'ip' => '8.8.8.9'])->assertTooManyRequests();
        for ($i = 0; $i < 10; $i++) {
            $this->ask(['email' => "new{$i}@example.com"])->assertNoContent();
        }
        $this->ask(['email' => 'last@example.com'])->assertTooManyRequests();
        Mail::assertSentCount(15);
    }

    public function test_the_mail_does_not_work(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('no mail'));
        $this->ask()->assertInternalServerError();
    }
}
