<?php

namespace App\Providers;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

/** Settings that work for every request and every command */
class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // The database belongs to the game and the forum: the framework must never build or clear it
        DB::prohibitDestructiveCommands();
        Event::listen(function (CommandStarting $event): void {
            if (preg_match('/^(migrate|db:wipe|db:seed|schema:)/', (string) $event->command)) {
                throw new RuntimeException('This command is forbidden: the database is shared with the game and the forum.');
            }
        });

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
