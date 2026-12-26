<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Attempts are counted in the database: a new session does not reset them. The old sites use the same table. */
class Attempts
{
    /** Attempts and seconds that are used when the caller does not give its own */
    public const LIMIT = 5;

    public const PERIOD = 900;

    /** Only looks, does not count */
    public function blocked(string $kind, int|string $who, int $limit = self::LIMIT, int $period = self::PERIOD): bool
    {
        return $this->count($kind, $who, $period) >= $limit;
    }

    /** Counts the attempt before it is checked, so requests sent at once cannot get more tries than allowed */
    public function take(string $kind, int|string $who, int $limit = self::LIMIT, int $period = self::PERIOD): bool
    {
        if ($this->blocked($kind, $who, $limit, $period)) {
            return false;
        }
        DB::table('site_attempts')->where('time', '<', time() - 86400)->delete();
        DB::table('site_attempts')->insert(['kind' => $kind, 'who' => (string) $who, 'time' => time()]);

        return $this->count($kind, $who, $period) <= $limit;
    }

    /** A successful attempt forgives the failed ones */
    public function clear(string $kind, int|string $who): void
    {
        DB::table('site_attempts')->where('kind', $kind)->where('who', (string) $who)->delete();
    }

    /** Attempts for the last seconds of the period */
    private function count(string $kind, int|string $who, int $period): int
    {
        return DB::table('site_attempts')->where('kind', $kind)->where('who', (string) $who)->where('time', '>', time() - $period)->count();
    }
}
