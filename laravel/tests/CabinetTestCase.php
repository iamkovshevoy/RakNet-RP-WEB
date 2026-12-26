<?php

namespace Tests;

use App\Models\Member;

/** The base of the tests of the cabinet: short addresses lead to its host */
abstract class CabinetTestCase extends TestCase
{
    protected function prepareUrlForRequest($uri): string
    {
        return str_starts_with($uri, 'http') ? $uri : 'http://ucp.test'.$uri;
    }

    /** Logs the player in. For an account without the security code. */
    protected function play(Member $member, bool $remember = false): static
    {
        $this->post('/login', ['login' => $member->name, 'password' => self::PASSWORD] + ($remember ? ['remember' => 1] : []))->assertRedirect();

        return $this;
    }
}
