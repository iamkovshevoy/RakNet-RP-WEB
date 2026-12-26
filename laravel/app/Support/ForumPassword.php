<?php

namespace App\Support;

use App\Models\Member;
use Illuminate\Support\Facades\DB;

/**
 * Passwords of the forum and the game: bcrypt of md5(md5(salt) . md5(password)).
 * The forum changes the typed text before that, so the same has to be done here.
 */
class ForumPassword
{
    /** Whether this is the password of the account */
    public static function verify(Member $member, string $password): bool
    {
        $compiled = self::compile($member->members_pass_salt, self::clean($password, self::stripsSpaces()));

        if ($member->members_pass_bcrypt !== '') {
            return password_verify($compiled, $member->members_pass_bcrypt);
        }

        // An account that has not been converted yet. The forum or the game does it at the next login there.
        return hash_equals(strtolower($member->members_pass_hash), $compiled);
    }

    /** Signs that the forum changes are not allowed, so the password is the same everywhere */
    public static function isValid(string $password): bool
    {
        return preg_match('/^[\x21-\x7E]{6,24}$/D', $password) && ! preg_match('/[&<>"\'$!\\\\]/', $password);
    }

    /**
     * Columns of a new password, as the forum and the game write them.
     * members_pass_hash gets a random value: links for unsubscribing are made of it.
     *
     * @return array<string, string>
     */
    public static function columns(Member $member, string $password): array
    {
        return [
            'members_pass_bcrypt' => password_hash(self::compile($member->members_pass_salt, self::clean($password)), PASSWORD_BCRYPT, ['cost' => 12]),
            'members_pass_hash' => 'x'.substr(bin2hex(random_bytes(16)), 0, 31),
        ];
    }

    /** The text that is hashed with bcrypt. Old accounts keep it in members_pass_hash as it is. */
    public static function compile(string $salt, string $cleaned): string
    {
        return md5(md5($salt).md5($cleaned));
    }

    /** IPSText::parseCleanValue and the trim of han_login::verifyLogin, the order of the steps matters */
    public static function clean(string $text, bool $stripSpaces = false): string
    {
        $text = preg_replace('/\\\(?!&amp;#|\?#)/', '&#092;', $text);
        $text = str_replace('&#032;', ' ', $text);
        $text = str_replace(["\r\n", "\n\r", "\r"], "\n", $text);
        $text = str_replace('&', '&amp;', $text);
        $text = str_replace('<!--', '&#60;&#33;--', $text);
        $text = str_replace('-->', '--&#62;', $text);
        $text = str_ireplace('<script', '&#60;script', $text);
        $text = str_replace(
            ['>', '<', '"', "\n", '$', '!', "'"],
            ['&gt;', '&lt;', '&quot;', '<br />', '&#036;', '&#33;', '&#39;'],
            $text
        );
        $text = preg_replace('/&amp;#([0-9]+);/s', '&#\\1;', $text);
        $text = preg_replace('/&#(\d+?)([^\d;])/i', '&#\\1;\\2', $text);

        // Single bytes, also inside of Cyrillic letters: the forum does the same
        if ($stripSpaces) {
            $text = str_replace([chr(160), chr(173)], ' ', $text);
        }

        return trim($text);
    }

    /** A setting of the forum: whether special spaces are turned into usual ones */
    private static function stripsSpaces(): bool
    {
        $setting = DB::table('core_sys_conf_settings')->where('conf_key', 'strip_space_chr')->first(['conf_value', 'conf_default']);

        return $setting !== null && (bool) ($setting->conf_value !== null && $setting->conf_value !== '' ? $setting->conf_value : $setting->conf_default);
    }
}
