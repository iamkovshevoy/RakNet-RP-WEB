<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;

/**
 * Whoever enters the cabinet is logged in on the forum and in the old cabinet too: they read the same cookies.
 * It does not work backwards: the login of the forum does not open the cabinet.
 */
class ForumLogin
{
    private const DAY = 86400;

    /** Sets the cookies of the forum, if the sites have a common domain */
    public function enter(Member $member, bool $remember): void
    {
        if (! $this->isShared()) {
            return;
        }
        $days = (int) $this->setting('login_key_expire');
        $key = $member->member_login_key;
        if ($key === '' || ($days > 0 && $member->member_login_key_expire <= time())) {
            // The site does not change an account that is in the game now. The player can log in on the forum as usual.
            $key = md5(random_bytes(32));
            $values = ['member_login_key' => $key, 'member_login_key_expire' => $days > 0 ? time() + $days * self::DAY : 0];
            if (! DB::table('members')->where('member_id', $member->member_id)->where('Online', 0)->update($values)) {
                return;
            }
        }

        // The forum looks at the cookies only when it has no session, and a visit of a guest has already opened one
        DB::table('sessions')->where('member_id', 0)->where('ip_address', request()->ip())->delete();
        $minutes = $remember ? ($days ?: 365) * 1440 : 0;
        $this->cookie('member_id', (string) $member->member_id, $minutes);
        $this->cookie('pass_hash', $key, $minutes);
    }

    /** Closes the session of the forum and removes its cookies */
    public function leave(?Member $member): void
    {
        if (! $this->isShared()) {
            return;
        }
        if ($member !== null) {
            DB::table('sessions')->where('member_id', $member->member_id)->where('ip_address', request()->ip())->delete();
        }
        $this->cookie('member_id', '0', 0);
        $this->cookie('pass_hash', '0', 0);
    }

    /** Without a common domain the browser would not send our cookies to the forum */
    private function isShared(): bool
    {
        return (string) config('raknet.forum_cookie_domain') !== '';
    }

    /** The forum reads the cookies as they are, so they are not encrypted */
    private function cookie(string $name, string $value, int $minutes): void
    {
        $name = $this->setting('cookie_id').$name;
        EncryptCookies::except($name);
        $secure = str_starts_with(config('raknet.forum_url'), 'https://');
        Cookie::queue(Cookie::make($name, $value, $minutes, '/', config('raknet.forum_cookie_domain'), $secure, true));
    }

    /** A setting of the forum. An empty value means the default one. */
    private function setting(string $key): string
    {
        $row = DB::table('core_sys_conf_settings')->where('conf_key', $key)->first(['conf_value', 'conf_default']);

        return (string) ((string) $row?->conf_value !== '' ? $row?->conf_value : $row?->conf_default);
    }
}
