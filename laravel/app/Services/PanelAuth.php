<?php

namespace App\Services;

use App\Mail\Letter;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The entrance to the panel: the password of the forum, then the code from the letter and the security code.
 * It belongs to one account and is void after a pause or after a change of the password or the security code.
 */
class PanelAuth
{
    /** Seconds without a request, after which the login ends */
    private const PAUSE = 1800;

    /** Seconds from the login, after which it ends in any case */
    private const LONGEST = 28800;

    /** Life of the code from the letter, in seconds */
    private const LETTER_TIME = 600;

    /** How long the codes are waited for after the password, in seconds */
    private const PENDING_TIME = 900;

    public function __construct(private Request $request, private Attempts $attempts, private Credentials $credentials, private Journal $journal) {}

    /** Returns null or the reason of the refusal. The reason never tells whether the account exists or is an administrator. */
    public function password(string $nick, string $password): ?string
    {
        $member = $this->credentials->check('panel', $nick, $password, fn (Member $member) => $member->Admin > 0);
        if (is_string($member)) {
            return $member;
        }

        $this->request->session()->invalidate();
        $this->request->session()->put('panel.pending', ['id' => $member->member_id, 'mark' => $this->mark($member), 'start' => time()]);

        return null;
    }

    /** The account that has given the password and has to enter the codes */
    public function pending(): ?Member
    {
        $pending = $this->request->session()->get('panel.pending');
        if (! is_array($pending) || time() - $pending['start'] > self::PENDING_TIME) {
            return null;
        }

        return $this->find($pending);
    }

    /** Returns null or the reason why the letter was not sent */
    public function sendLetter(Member $member): ?string
    {
        if ($this->attempts->blocked('admin_letter', $member->member_id, 10, 3600)) {
            return 'Слишком много писем. Повторите через час';
        }
        if (! $this->attempts->take('admin_letter', $member->member_id, 1, 60)) {
            return 'Письмо с кодом уже отправлено. Обновите страницу через минуту, чтобы получить новое';
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        try {
            Mail::to($member->email)->send(new Letter('Вход в админ-панель', ["Код доступа: {$code}", 'Код действует 10 минут.'], (string) $this->request->ip()));
        } catch (Throwable $error) {
            report($error);

            return 'Не удалось отправить письмо. Повторите через минуту';
        }
        $this->request->session()->put('panel.letter', ['id' => $member->member_id, 'code' => $code, 'time' => time()]);

        return null;
    }

    /** Whether the code from the letter can still be entered */
    public function hasLetter(Member $member): bool
    {
        $letter = $this->request->session()->get('panel.letter');

        return is_array($letter) && $letter['id'] === $member->member_id && time() - $letter['time'] <= self::LETTER_TIME;
    }

    /** Returns null or the reason of the refusal. One attempt per login. */
    public function codes(Member $member, string $letter, string $code): ?string
    {
        $valid = $this->hasLetter($member) && hash_equals($this->request->session()->get('panel.letter')['code'], $letter);
        $allowed = $this->attempts->take('admin', $member->member_id);
        $valid = $this->isCode($member, $code) && $valid;
        $this->request->session()->invalidate();
        if (! $allowed) {
            return 'Слишком много неверных кодов. Повторите через 15 минут';
        }
        if (! $valid) {
            return 'Неверный код с почты или код безопасности. Войдите ещё раз';
        }

        $this->request->session()->put('panel.admin', ['id' => $member->member_id, 'mark' => $this->mark($member), 'start' => time(), 'last' => time()]);
        $this->attempts->clear('admin', $member->member_id);
        $this->journal->add($member, 'panel_login', $member->name.' вошёл в админ-панель');

        return null;
    }

    /** The security code once more before a dangerous action. Returns null or the reason of the refusal. */
    public function confirm(Member $admin, string $code): ?string
    {
        if (! $this->attempts->take('admin', $admin->member_id)) {
            return 'Слишком много неверных кодов. Повторите через 15 минут';
        }
        if (! $this->isCode($admin, $code)) {
            return 'Код безопасности введён неверно, аккаунт не удалён';
        }
        $this->attempts->clear('admin', $admin->member_id);

        return null;
    }

    /** The administrator of this request. The account is read from the database every time. */
    public function check(): ?Member
    {
        $entered = $this->request->session()->get('panel.admin');
        if (! is_array($entered)) {
            return null;
        }
        $admin = $this->find($entered);
        if ($admin === null || time() - $entered['last'] > self::PAUSE || time() - $entered['start'] > self::LONGEST) {
            $this->request->session()->forget('panel.admin');

            return null;
        }
        $this->request->session()->put('panel.admin.last', time());

        // The page gets its own copy of this class, but the same request
        $this->request->attributes->set('admin', $admin);

        return $admin;
    }

    /** The administrator found by check(). The routes with the middleware "admin" always have one. */
    public function admin(): Member
    {
        return $this->request->attributes->get('admin') ?? abort(403);
    }

    /** Ends the login of the panel in this browser */
    public function logout(): void
    {
        $this->request->session()->invalidate();
    }

    /** A section that is not in config/raknet.php is closed for everybody */
    public static function allowed(Member $admin, string $section): bool
    {
        $level = config("raknet.sections.{$section}");

        return $level !== null && $admin->Admin >= $level;
    }

    /** An empty security code never fits: without it there is no way into the panel */
    private function isCode(Member $member, string $code): bool
    {
        return (string) $member->code !== '' && hash_equals((string) $member->code, $code);
    }

    /**
     * The account, if it is still an administrator and its mark has not changed
     *
     * @param  array{id: int, mark: string}  $saved
     */
    private function find(array $saved): ?Member
    {
        $member = Member::with('group')->find($saved['id']);

        return $member !== null && $member->Admin > 0 && hash_equals($this->mark($member), $saved['mark']) ? $member : null;
    }

    /** Changes together with the password, the login key of the forum or the security code */
    private function mark(Member $member): string
    {
        return hash('sha256', implode(':', [$member->member_id, $member->code, $member->member_login_key, $member->members_pass_bcrypt]));
    }
}
