<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Support\Facades\Cookie;

/**
 * The entrance of players: the password of the game, then the security code if the player has turned it on.
 * A remembered browser does not ask for the password, but the code is asked in every new session.
 */
class CabinetAuth
{
    /** The cookie of "remember me" and its life in seconds */
    private const COOKIE = 'raknet_remember';

    private const REMEMBER_TIME = 14 * 86400;

    /** How long the security code is waited for, in seconds */
    private const PENDING_TIME = 900;

    /** Accounts that have not confirmed the letter of the forum */
    private const VALIDATING_GROUP = 1;

    public function __construct(private Attempts $attempts, private Credentials $credentials, private AccountEmail $email, private ForumLogin $forum) {}

    /** Returns null or the reason of the refusal */
    public function password(string $nick, string $password, bool $remember): ?string
    {
        $member = $this->credentials->check('login', $nick, $password);
        if (is_string($member)) {
            return $member;
        }
        if ($member->member_group_id === self::VALIDATING_GROUP) {
            return 'Аккаунт ещё не подтверждён. Проверьте почту, указанную при регистрации';
        }

        request()->session()->invalidate();
        if ((string) $member->code === '') {
            $this->enter($member, $remember);
        } else {
            request()->session()->put('cabinet.pending', ['id' => $member->member_id, 'mark' => $this->passwordMark($member), 'start' => time(), 'remember' => $remember]);
        }

        return null;
    }

    /** The account that has given the password, now or earlier in this browser, and has to enter the security code */
    public function pending(): ?Member
    {
        $pending = request()->session()->get('cabinet.pending');
        if (is_array($pending) && time() - $pending['start'] <= self::PENDING_TIME) {
            return $this->find($pending, $this->passwordMark(...));
        }

        return $this->remembered();
    }

    /** Returns null or the reason of the refusal. One attempt per login. */
    public function code(Member $member, string $code): ?string
    {
        $remember = request()->session()->get('cabinet.pending.remember', true);
        $allowed = $this->attempts->take('code', $member->member_id);
        $valid = (string) $member->code !== '' && hash_equals((string) $member->code, $code);
        if (! $allowed || ! $valid) {
            $this->logout();

            return $allowed ? 'Неверный код безопасности. Войдите ещё раз' : 'Слишком много неверных кодов. Повторите через 15 минут';
        }

        $this->attempts->clear('code', $member->member_id);
        request()->session()->invalidate();
        $this->enter($member, $remember);
        $this->email->trust($member);

        return null;
    }

    /** The player of this request or null for a guest. The account is read from the database every time. */
    public function check(): ?Member
    {
        $entered = request()->session()->get('cabinet.member');
        $member = is_array($entered) ? $this->find($entered, $this->fullMark(...)) : null;
        if ($member === null) {
            request()->session()->forget('cabinet.member');
            $member = $this->remembered();
            if ($member !== null && (string) $member->code !== '') {
                $member = null;
            }
            if ($member !== null) {
                request()->session()->regenerate();
                $this->enter($member, true);
            }
        }
        request()->attributes->set('player', $member);

        return $member;
    }

    /** The player found by check() at the start of the request */
    public function player(): ?Member
    {
        return request()->attributes->get('player');
    }

    /** The player has changed the password or the code: this browser stays logged in */
    public function renew(): void
    {
        $member = Member::find($this->player()->member_id);
        request()->session()->regenerate();
        $this->enter($member, request()->cookie(self::COOKIE) !== null);
    }

    /** Leaves the cabinet and the forum, also in this browser next time */
    public function logout(): void
    {
        $this->forum->leave($this->player());
        request()->session()->invalidate();
        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    /** Writes the player into the session, into the cookie if asked, and into the forum */
    private function enter(Member $member, bool $remember): void
    {
        request()->session()->put('cabinet.member', ['id' => $member->member_id, 'mark' => $this->fullMark($member)]);
        if ($remember) {
            $value = json_encode(['id' => $member->member_id, 'mark' => $this->passwordMark($member), 'until' => time() + self::REMEMBER_TIME]);
            Cookie::queue(Cookie::make(self::COOKIE, $value, intdiv(self::REMEMBER_TIME, 60)));
        } else {
            Cookie::queue(Cookie::forget(self::COOKIE));
        }
        $this->forum->enter($member, $remember);
    }

    /** The cookie is encrypted and signed by the framework. A change of the password makes it void. */
    private function remembered(): ?Member
    {
        $value = request()->cookie(self::COOKIE);
        $saved = is_string($value) ? json_decode($value, true) : null;
        if (! is_array($saved) || ! isset($saved['id'], $saved['mark'], $saved['until']) || $saved['until'] < time()) {
            return null;
        }

        return $this->find($saved, $this->passwordMark(...));
    }

    /** The account, if its mark has not changed since the login */
    private function find(array $saved, callable $mark): ?Member
    {
        $member = Member::with('group')->find($saved['id']);

        return $member !== null && hash_equals($mark($member), $saved['mark']) ? $member : null;
    }

    /** Changes together with the password. The mark is a hash, so the session and the cookie do not keep the password itself. */
    private function passwordMark(Member $member): string
    {
        return hash('sha256', implode(':', [$member->member_id, $member->members_pass_bcrypt, $member->members_pass_hash]));
    }

    /** Changes together with the password or with the security code */
    private function fullMark(Member $member): string
    {
        return hash('sha256', $this->passwordMark($member).':'.$member->code);
    }
}
