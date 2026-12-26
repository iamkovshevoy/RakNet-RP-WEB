<?php

namespace App\Services;

use App\Mail\Letter;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

/**
 * The security code protects from those who know the password, but the forum changes the email by the password alone.
 * So after a change of the address the code can be reset only after a few days, and the old address gets a letter.
 */
class AccountEmail
{
    /** Three days, in seconds */
    private const WAIT = 259200;

    /** The code proves the owner, so the present email is trusted from now on */
    public function trust(Member $member): void
    {
        $this->write($member, 0);
    }

    /** How many seconds are left until the reset */
    public function wait(Member $member): int
    {
        $known = DB::table('site_emails')->where('member_id', $member->member_id)->first(['email', 'since']);
        if ($known?->email === $member->email) {
            return max(0, $known->since + self::WAIT - time());
        }

        $this->write($member, time());
        if ($known !== null) {
            Letter::toPlayer($member, 'Почта аккаунта изменилась', [
                'На вашем аккаунте сменили почту и попросили сбросить код безопасности.',
                'Если это были не вы, срочно смените пароль на форуме и обратитесь к администрации.',
            ], email: $known->email);
        }

        return self::WAIT;
    }

    /** Remembers the present email. Zero: trusted, a time: the moment when the change was noticed. */
    private function write(Member $member, int $since): void
    {
        DB::table('site_emails')->upsert(['member_id' => $member->member_id, 'email' => $member->email, 'since' => $since], ['member_id'], ['email', 'since']);
    }
}
