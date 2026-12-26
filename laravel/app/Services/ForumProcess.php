<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\PhpExecutableFinder;
use Throwable;

/**
 * Runs the code of the forum in a process of its own: the forum changes the settings of PHP, the handling
 * of errors and global variables, so it must not be loaded together with the framework.
 */
class ForumProcess
{
    /** The answer starts after this mark: the forum can print something of its own before it */
    private const RESULT = '@@RESULT@@';

    /** Whether the folder of the forum is set in .env and really has the forum */
    public function ready(): bool
    {
        return config('raknet.forum_path') !== '' && is_file($this->path().'conf_global.php');
    }

    /** Returns null or the text of the error for the log */
    public function deleteMember(int $id, int $adminLevel, bool $adminHasForumPanel): ?string
    {
        // The script refuses to work if the forum is connected to another database
        $input = json_encode([
            'forum' => $this->path(),
            'server' => DB::scalar('SELECT CONCAT(@@hostname, ":", @@port, "/", DATABASE())'),
            'id' => $id,
            'admin_level' => $adminLevel,
            'forum_panel' => $adminHasForumPanel,
        ], JSON_THROW_ON_ERROR);

        try {
            $result = Process::path(base_path('forum-bridge'))->timeout(120)->env($this->environment())->input($input)->run([$this->php(), base_path('forum-bridge/delete-member.php')]);
        } catch (Throwable $error) {
            return get_class($error).': '.$error->getMessage();
        }
        $position = strrpos($result->output(), self::RESULT);
        $answer = $position === false ? null : json_decode(substr($result->output(), $position + strlen(self::RESULT)), true);
        if (! is_array($answer)) {
            return 'no answer, exit code '.$result->exitCode().' '.mb_strcut($result->output().$result->errorOutput(), 0, 2000);
        }

        return $answer['error'] ?? null;
    }

    /**
     * A web server passes only a part of the environment, and PHP does not start in Windows without SystemRoot.
     * False removes a variable: the forum does not need the secrets of the panel.
     *
     * @return array<string, string|false>
     */
    private function environment(): array
    {
        $environment = array_filter(['SystemRoot' => getenv('SystemRoot'), 'TEMP' => getenv('TEMP'), 'PATH' => getenv('PATH')], is_string(...));

        return $environment + ['APP_KEY' => false, 'DB_PASSWORD' => false, 'MAIL_PASSWORD' => false];
    }

    /** The folder of the forum with one slash at the end */
    private function path(): string
    {
        return rtrim((string) config('raknet.forum_path'), '/\\').'/';
    }

    /** The command line PHP: under a web server PHP_BINARY can be another program */
    private function php(): string
    {
        return config('raknet.php_binary') ?: ((new PhpExecutableFinder)->find(false) ?: 'php');
    }
}
