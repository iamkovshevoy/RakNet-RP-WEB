<?php

namespace Tests;

use App\Models\Member;

abstract class CabinetTestCase extends TestCase
{
    protected function prepareUrlForRequest($uri): string
    {
        return str_starts_with($uri, 'http') ? $uri : 'http://ucp.test'.$uri;
    }

    protected function play(Member $member, bool $remember = false): static
    {
        $this->post('/login', ['login' => $member->name, 'password' => self::PASSWORD] + ($remember ? ['remember' => 1] : []))->assertRedirect();

        return $this;
    }
}
