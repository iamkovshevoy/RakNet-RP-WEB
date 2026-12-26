<?php

namespace App\Services;

use App\Models\Member;
use App\Support\ForumPassword;
use App\Support\Text;
use Closure;

/** The nick and the password of the game, the same for the panel and the cabinet. Attempts are counted apart. */
class Credentials
{
    /** Attempts of one address with any nick, and with one nick from any address */
    private const ADDRESS_LIMIT = 20;

    private const NICK_LIMIT = 50;

    public function __construct(private Attempts $attempts) {}

    /**
     * Returns the account or the reason of the refusal. The reason never tells whether the account exists.
     *
     * @param  ?Closure(Member): bool  $accept  who else is refused, with the same answer
     */
    public function check(string $kind, string $nick, string $password, ?Closure $accept = null): Member|string
    {
        $nick = strtolower(trim($nick));
        $ip = (string) request()->ip();
        $pair = sha1($nick.'|'.$ip);
        $allowed = $this->attempts->take("{$kind}_pair", $pair)
            && $this->attempts->take("{$kind}_ip", $ip, self::ADDRESS_LIMIT)
            && $this->attempts->take("{$kind}_nick", sha1($nick), self::NICK_LIMIT);
        if (! $allowed) {
            return 'Слишком много попыток. Повторите через 15 минут';
        }

        $member = Text::fitsGame($nick) ? Member::where('members_l_username', $nick)->first() : null;
        if ($member === null) {
            // The same work as for a real account, so the time of the answer does not give it away
            password_verify($password, '$2y$12$'.str_repeat('a', 53));

            return 'Неверный ник или пароль';
        }
        if (! ForumPassword::verify($member, $password) || ($accept !== null && ! $accept($member))) {
            return 'Неверный ник или пароль';
        }
        $this->attempts->clear("{$kind}_pair", $pair);

        return $member;
    }
}
