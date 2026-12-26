<?php

namespace App\Http\Controllers\Admin;

use App\Services\PanelAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The login of the panel in two steps: the password, then the code from the letter with the security code */
class LoginController
{
    public function __construct(private PanelAuth $auth) {}

    /** Step 1, the form */
    public function password(): View|RedirectResponse
    {
        return $this->auth->check() ? redirect()->route('home') : view('admin.login');
    }

    /** Step 1, the check */
    public function checkPassword(Request $request): RedirectResponse
    {
        $nick = $request->input('nick');
        $password = $request->input('password');
        if (! is_string($nick) || ! is_string($password) || $nick === '' || $password === '' || max(strlen($nick), strlen($password)) > 255) {
            return redirect()->route('login')->with('error', 'Введите ник и пароль');
        }
        $error = $this->auth->password($nick, $password);

        return $error === null ? redirect()->route('login.codes') : redirect()->route('login')->with('error', $error)->withInput(['nick' => $nick]);
    }

    /** Step 2, the form. Opening it sends the letter, if there is no fresh one. */
    public function codes(): View|RedirectResponse
    {
        $member = $this->auth->pending();
        if ($member === null) {
            return redirect()->route('login');
        }
        if ((string) $member->code === '') {
            return view('admin.codes', ['member' => $member, 'type' => 'danger', 'text' => 'Для входа нужен код безопасности. Включите его в настройках личного кабинета.']);
        }
        if ($this->auth->hasLetter($member)) {
            return view('admin.codes', ['member' => $member, 'type' => 'info', 'text' => session('error', 'Код отправлен на почту аккаунта')]);
        }
        $error = $this->auth->sendLetter($member);

        return view('admin.codes', ['member' => $member, 'type' => $error === null ? 'info' : 'warning', 'text' => $error ?? 'Код отправлен на почту аккаунта']);
    }

    /** Step 2, the check. After a wrong code the login starts again. */
    public function checkCodes(Request $request): RedirectResponse
    {
        $member = $this->auth->pending();
        if ($member === null) {
            return redirect()->route('login');
        }
        $letter = $request->input('letter');
        $code = $request->input('code');
        if (! is_string($letter) || ! is_string($code)) {
            return redirect()->route('login.codes')->with('error', 'Заполните все поля');
        }
        $error = $this->auth->codes($member, $letter, $code);

        return $error === null ? redirect()->route('home') : redirect()->route('login')->with('error', $error);
    }

    /** POST only: a link from another site must not end the login */
    public function logout(): RedirectResponse
    {
        $this->auth->logout();

        return redirect()->route('login');
    }
}
