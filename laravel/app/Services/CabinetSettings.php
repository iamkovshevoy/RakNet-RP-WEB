<?php

namespace App\Services;

use App\Mail\Letter;
use App\Models\Member;
use App\Support\ForumPassword;
use Illuminate\Support\Facades\DB;

/**
 * Changes that players make to their accounts. Every method returns null or the reason of the refusal.
 * An account that is in the game is never changed: the game keeps its own copy.
 */
class CabinetSettings
{
    private const TOO_MANY_CODES = 'Слишком много неверных кодов. Повторите через 15 минут';

    /** Digits in the security code */
    private const CODE_LENGTH = 8;

    /** Life of the link for the reset, in seconds */
    private const LINK_TIME = 3600;

    /** Letters with the link for one player in an hour */
    private const LINKS_PER_HOUR = 3;

    public function __construct(private Attempts $attempts, private AccountEmail $email, private OfflinePlayer $players) {}

    /** The password is common for the game, the forum and the sites */
    public function password(Member $member, string $old, string $new, string $repeat): ?string
    {
        if ($old === '' || $new === '' || $repeat === '') {
            return 'Заполните все поля!';
        }
        if (! $this->attempts->take('password', $member->member_id)) {
            return 'Слишком много неверных паролей. Повторите через 15 минут.';
        }
        if (! ForumPassword::verify($member, $old)) {
            return 'Неверно введён текущий пароль!';
        }
        $this->attempts->clear('password', $member->member_id);
        if ($old === $new) {
            return 'Старый и новый пароль не должны совпадать!';
        }
        if ($new !== $repeat) {
            return 'Поле новый пароль и повтор не совпадают!';
        }
        if (! ForumPassword::isValid($new)) {
            return 'Пароль должен быть от 6 до 24 символов: латинские буквы, цифры и знаки, кроме пробела и & < > " \' $ ! \\';
        }
        if (! $this->save($member, ForumPassword::columns($member, $new) + ['member_login_key' => md5(random_bytes(32))])) {
            return OfflinePlayer::IN_GAME;
        }

        // The forum on all devices has to ask for the new password
        DB::table('sessions')->where('member_id', $member->member_id)->delete();
        Letter::toPlayer($member, 'Смена пароля', ['Вы сменили пароль на нашем сервере. На других устройствах нужно войти заново.', 'Если это были не вы, восстановите пароль на форуме.']);

        return null;
    }

    /** Turns the security code on: it is made here and comes by email */
    public function enableCode(Member $member): ?string
    {
        // The code that is already on can only be switched off by entering it
        return (string) $member->code !== '' ? 'Код безопасности уже включён.' : $this->newCode($member, 'Вы установили код безопасности.');
    }

    /** Turns the security code off */
    public function disableCode(Member $member, string $code): ?string
    {
        if (! $this->attempts->take('code', $member->member_id)) {
            return self::TOO_MANY_CODES;
        }
        if (! hash_equals((string) $member->code, $code)) {
            return 'Неверный код безопасности. Войдите ещё раз';
        }
        $this->attempts->clear('code', $member->member_id);

        return $this->save($member, ['code' => '']) ? null : OfflinePlayer::IN_GAME;
    }

    /** Whether others may see the profile */
    public function privacy(Member $member, int $setup): ?string
    {
        if (! in_array($setup, [Member::PROFILE_OPEN, Member::PROFILE_CLOSED], true)) {
            return 'Вы не выбрали параметр';
        }

        return $this->save($member, ['profile_setup' => $setup]) ? null : OfflinePlayer::IN_GAME;
    }

    /** Sends the link for the reset of the security code */
    public function sendResetLink(Member $member): ?string
    {
        if ($member->Online) {
            return OfflinePlayer::IN_GAME;
        }
        if ((string) $member->code === '') {
            return 'Код безопасности на вашем аккаунте не включён.';
        }
        $wait = $this->email->wait($member);
        if ($wait > 0) {
            return 'Почта аккаунта недавно изменилась. Для защиты аккаунта сброс кода будет доступен '.date('d.m.Y в H:i', time() + $wait).'.';
        }
        if (! $this->attempts->take('forgot', $member->member_id, self::LINKS_PER_HOUR, 3600)) {
            return 'Вы уже запросили несколько писем. Проверьте почту или повторите через час.';
        }

        // The database keeps only the hash: the link cannot be restored from it. A new link replaces the old one.
        $key = bin2hex(random_bytes(32));
        DB::table('confirm_link')->upsert(['c_id' => $member->member_id, 'c_hash' => hash('sha256', $key), 'c_ip' => (string) request()->ip(), 'c_time' => time()], ['c_id'], ['c_hash', 'c_ip', 'c_time']);
        $sent = Letter::toPlayer($member, 'Сброс кода безопасности', ['Вы сделали запрос на сброс кода безопасности.', 'Если это были не вы, смените пароль.', 'Ссылка действует один час:'], route('cabinet.confirm', $key));

        return $sent ? null : 'Не удалось отправить письмо. Повторите позже.';
    }

    /** Only the own code, only once and only with a fresh link */
    public function resetCode(Member $member, string $key): ?string
    {
        if ($member->Online) {
            return OfflinePlayer::IN_GAME;
        }
        // The email could change after the letter had been sent
        if ($this->email->wait($member) > 0) {
            return 'Почта аккаунта недавно изменилась. Запросите новую ссылку позже.';
        }
        $used = DB::table('confirm_link')->where('c_id', $member->member_id)->where('c_hash', hash('sha256', $key))->where('c_time', '>', time() - self::LINK_TIME)->delete();

        return $used ? $this->newCode($member, 'Вы сбросили код безопасности.') : 'Ссылка неверная или устарела. Запросите новую.';
    }

    /** Writes a new code and sends it. Without the letter the code is taken back. */
    private function newCode(Member $member, string $text): ?string
    {
        $code = '';
        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= random_int(0, 9);
        }
        if (! $this->save($member, ['code' => $code])) {
            return OfflinePlayer::IN_GAME;
        }
        if (! Letter::toPlayer($member, 'Смена кода безопасности', [$text, "Новый код безопасности: {$code}"])) {
            // Nobody knows the new code, so the player would be locked out
            DB::table('members')->where('member_id', $member->member_id)->where('code', $code)->update(['code' => (string) $member->code]);

            return 'Не удалось отправить письмо с кодом, поэтому код не изменён. Повторите позже.';
        }
        $this->attempts->clear('code', $member->member_id);
        $this->email->trust($member);

        return null;
    }

    /** Writes the columns only while the player is not in the game. False: the player is in the game. */
    private function save(Member $member, array $values): bool
    {
        return $this->players->change($member->member_id, fn () => DB::table('members')->where('member_id', $member->member_id)->update($values)) === null;
    }
}
