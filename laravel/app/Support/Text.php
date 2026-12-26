<?php

namespace App\Support;

/** Text from players and administrators: checks and masks for the search */
class Text
{
    /** The shortest part of a nick that is searched for */
    public const SEARCH_LENGTH = 3;

    /** Tables of the game keep text in cp1251, a comparison with other symbols fails with an error */
    public static function fitsGame(string $text): bool
    {
        return mb_check_encoding($text, 'UTF-8') && @iconv('UTF-8', 'CP1251', $text) !== false;
    }

    /** Mask of LIKE for a part of a nick */
    public static function mask(string $text): string
    {
        return '%'.addcslashes($text, '%_\\').'%';
    }

    /**
     * Numbers of the property in one line for the journal
     *
     * @param  iterable<int|string>  $numbers
     */
    public static function numbers(iterable $numbers): string
    {
        $text = implode(', ', [...$numbers]);

        return $text === '' ? 'нет' : $text;
    }
}
