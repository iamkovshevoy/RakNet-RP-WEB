<?php

namespace App\Http\Controllers\Cabinet;

use App\Models\Member;
use App\Services\CabinetAuth;
use App\Services\CabinetSettings;
use App\Services\OfflinePlayer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController
{
    private const HISTORY = 200;

    public function __construct(private CabinetAuth $auth, private CabinetSettings $settings) {}

    public function index(): View
    {
        $member = $this->auth->player();
        if ($member->Online) {
            return view('cabinet.message', ['title' => 'Настройки', 'type' => 'danger', 'text' => OfflinePlayer::IN_GAME]);
        }

        return view('cabinet.settings', [
            'member' => $member,
            'history' => DB::table('smember_log')->where('userid', $member->member_id)->orderByDesc('id')->limit(self::HISTORY)->get(['id', 'name', 'browser', 'ip', 'time']),
        ]);
    }

    public function password(Request $request): RedirectResponse
    {
        $error = $this->settings->password($this->auth->player(), $this->text($request, 'oldpassword'), $this->text($request, 'newpassword'), $this->text($request, 'newpasswordtwo'));

        return $this->result($error, 'Вы успешно сменили пароль!');
    }

    public function enableCode(): RedirectResponse
    {
        return $this->result($this->settings->enableCode($this->auth->player()), 'На ваш электронный адрес отправлено сообщение с кодом безопасности.');
    }

    public function disableCode(Request $request): RedirectResponse
    {
        $member = $this->auth->player();
        if ((string) $member->code === '') {
            return redirect()->route('cabinet.settings');
        }
        $error = $this->settings->disableCode($member, $this->text($request, 'offcode'));
        if ($error !== null && $error !== OfflinePlayer::IN_GAME) {
            $this->auth->logout();

            return redirect()->route('cabinet.login')->with('error', $error);
        }

        return $this->result($error, 'Код безопасности выключен');
    }

    public function privacy(Request $request): RedirectResponse
    {
        $setup = (int) $this->text($request, 'select');

        return $this->result($this->settings->privacy($this->auth->player(), $setup), $setup === Member::PROFILE_OPEN
            ? 'Вы разрешили просматривать ваш профиль другим пользователям.'
            : 'Вы запретили просматривать ваш профиль пользователям.');
    }

    private function result(?string $error, string $success): RedirectResponse
    {
        if ($error === null) {
            // A change of the password or the code closes all the logins except this one
            $this->auth->renew();
        }

        return redirect()->route('cabinet.settings')->with('result', [$error === null ? 'success' : 'danger', $error ?? $success]);
    }

    private function text(Request $request, string $name): string
    {
        $value = $request->input($name);

        return is_string($value) && strlen($value) <= 255 ? $value : '';
    }
}
