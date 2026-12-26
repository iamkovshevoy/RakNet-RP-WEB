<?php

namespace App\Http\Controllers\Game;

use App\Mail\Letter;
use App\Services\Attempts;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** The letter with the code of the registration. The game calls it with a HEAD request and does not read the answer. */
class EmailCodeController
{
    /** Letters in 15 minutes to one email */
    private const LETTERS_TO_ADDRESS = 5;

    /** Letters in 15 minutes for one IP of a player */
    private const LETTERS_TO_PLAYER = 10;

    public function __invoke(Request $request, Attempts $attempts): Response
    {
        // The game does not encode the address, so a plus comes as a space
        $email = str_replace(' ', '+', $this->text($request, 'email'));
        $code = $this->text($request, 'code');
        $name = $this->text($request, 'name');
        $ip = $this->text($request, 'ip');
        $key = (string) config('raknet.letter_key');

        abort_unless(
            $this->isGame($request)
            && $key !== '' && hash_equals($key, $this->text($request, 'authkey'))
            && filter_var($email, FILTER_VALIDATE_EMAIL)
            && preg_match('/^\d{4,10}$/D', $code)
            && preg_match('/^[a-z_]{1,24}$/iD', $name)
            && filter_var($ip, FILTER_VALIDATE_IP),
            403,
        );
        // Nobody may flood a foreign mailbox by registering with it again and again
        abort_unless($attempts->take('mail', md5(strtolower($email)), self::LETTERS_TO_ADDRESS) && $attempts->take('mail_ip', $ip, self::LETTERS_TO_PLAYER), 429);

        try {
            Mail::to($email)->send(new Letter('Подтверждение Email', ["Привет, {$name}.", "Код подтверждения: {$code}", 'Введите его в игре.'], $ip));
        } catch (Throwable $error) {
            report($error);
            abort(500);
        }

        return response()->noContent();
    }

    /**
     * Only the game server may send letters from here. Behind a proxy the address of the connection is the proxy itself,
     * so the addresses that it passes on must be allowed too.
     */
    private function isGame(Request $request): bool
    {
        $allowed = ['127.0.0.1', $request->server('SERVER_ADDR'), ...config('raknet.game_addresses')];
        $forwarded = explode(',', $request->header('X-Forwarded-For', '').','.$request->header('X-Real-IP', ''));
        $addresses = array_filter(array_map(trim(...), [(string) $request->server('REMOTE_ADDR'), ...$forwarded]));

        return $addresses !== [] && array_diff($addresses, array_filter($allowed)) === [];
    }

    /** A value from the address. An array in place of the text is taken as an empty one. */
    private function text(Request $request, string $name): string
    {
        $value = $request->query($name);

        return is_string($value) ? $value : '';
    }
}
