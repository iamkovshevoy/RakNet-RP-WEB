<?php

namespace App\Http\Controllers\Cabinet;

use App\Models\Member;
use App\Services\CabinetAuth;
use App\Services\CabinetSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** The reset of a forgotten security code. The password is enough to ask for it, but the link comes to the email. */
class CodeResetController
{
    private const TITLE = 'Сброс кода безопасности';

    public function __construct(private CabinetAuth $auth, private CabinetSettings $settings) {}

    /** The button that asks for the letter */
    public function form(): View|RedirectResponse
    {
        return $this->member() === null ? $this->login() : view('cabinet.forgot', ['title' => self::TITLE]);
    }

    /** Sends the letter with the link */
    public function send(): View|RedirectResponse
    {
        $member = $this->member();
        if ($member === null) {
            return $this->login();
        }

        return $this->message($this->settings->sendResetLink($member), 'info', 'На ваш электронный адрес отправлено сообщение с ссылкой о подтверждении действия.');
    }

    /** The link from the letter */
    public function confirm(string $key): View|RedirectResponse
    {
        $member = $this->member();
        if ($member === null) {
            return $this->login();
        }

        return $this->message($this->settings->resetCode($member, $key), 'success', 'На ваш электронный адрес отправлен новый код безопасности.');
    }

    /** Who has already given the password, also without the security code: that is what was forgotten */
    private function member(): ?Member
    {
        return $this->auth->player() ?? $this->auth->pending();
    }

    /** Without the password there is no reset */
    private function login(): RedirectResponse
    {
        return redirect()->route('cabinet.login')->with('error', 'Сначала введите ник и пароль. Если вы открывали ссылку из письма, после этого откройте её ещё раз');
    }

    /** A page with the refusal or with the success */
    private function message(?string $error, string $type, string $success): View
    {
        return view('cabinet.message', ['title' => self::TITLE, 'type' => $error === null ? $type : 'danger', 'text' => $error ?? $success]);
    }
}
