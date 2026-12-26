<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/** Lists for guests: many visitors at once must not repeat the same heavy query */
class Cached
{
    /** How long a list is kept, in seconds */
    private const SECONDS = 60;

    /** @return Collection<int, object> */
    public static function rows(string $key, Closure $query): Collection
    {
        // Only arrays are stored: the cache does not restore objects
        $rows = Cache::remember($key, self::SECONDS, fn () => $query()->map(fn (object $row) => (array) $row)->all());

        return collect($rows)->map(fn (array $row) => (object) $row);
    }

    /** The list has changed on the site itself: the next visitor gets a new one at once */
    public static function forget(string $key): void
    {
        Cache::forget($key);
    }
}
