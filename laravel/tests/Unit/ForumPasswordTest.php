<?php

namespace Tests\Unit;

use App\Support\ForumPassword;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Passwords are changed in the same way as in the forum */
class ForumPasswordTest extends TestCase
{
    /** The expected values are given by IPSText::parseCleanValue of the forum */
    public static function texts(): array
    {
        return [
            ['simple123', 'simple123'],
            ['a&b<c>"d\'', 'a&amp;b&lt;c&gt;&quot;d&#39;'],
            ['pa$$!', 'pa&#036;&#036;&#33;'],
            ['back\\slash', 'back&#092;slash'],
            ['  spaces  ', 'spaces'],
            ['<script>', '&#60;script&gt;'],
            ['<!--x-->', '&#60;&#33;--x--&#62;'],
            ['Пароль1', 'Пароль1'],
        ];
    }

    #[DataProvider('texts')]
    public function test_text_is_changed_as_on_the_forum(string $text, string $expected): void
    {
        $this->assertSame($expected, ForumPassword::clean($text));
    }
}
