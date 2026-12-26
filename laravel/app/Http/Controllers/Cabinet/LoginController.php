<?php

namespace App\Http\Controllers\Cabinet;

use App\Services\CabinetAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The login of players. The security code is asked only if the player has turned it on. */
class LoginController
{
    public function __construct(private CabinetAuth $auth) {}

    /** Step 1, the form */
    public function password(): View|RedirectResponse
    {
        if ($this->auth->player() !== null) {
            return redirect()->route('cabinet.profile');
        }

        return $this->auth->pending() !== null ? redirect()->route('cabinet.login.code') : view('cabinet.login');
    }

    /** Step 1, the check */
    public function checkPassword(Request $request): RedirectResponse
    {
        $nick = $request->input('login');
        $password = $request->input('password');
        if (! is_string($nick) || ! is_string($password) || trim($nick) === '' || $password === '' || max(strlen($nick), strlen($password)) > 255) {
            return redirect()->route('cabinet.login')->with('error', 'Введите ник и пароль');
        }
        $error = $this->auth->password($nick, $password, $request->boolean('remember'));

        return $error === null ? $this->next() : redirect()->route('cabinet.login')->with('error', $error)->withInput(['login' => $nick]);
    }

    /** Step 2, the form of the security code */
    public function code(): View|RedirectResponse
    {
        $member = $this->auth->pending();
        if ($this->auth->player() !== null || $member === null || (string) $member->code === '') {
            return $this->auth->player() !== null ? redirect()->route('cabinet.profile') : redirect()->route('cabinet.login');
        }

        return view('cabinet.code', ['name' => $member->name]);
    }

    /** Step 2, the check. After a wrong code the login starts again. */
    public function checkCode(Request $request): RedirectResponse
    {
        $member = $this->auth->pending();
        if ($this->auth->player() !== null || $member === null) {
            return redirect()->route('cabinet.login');
        }
        $code = $request->input('code');
        if (! is_string($code) || $code === '') {
            return redirect()->route('cabinet.login.code')->with('error', 'Введите код безопасности');
        }
        $error = $this->auth->code($member, $code);

        return $error === null ? redirect()->route('cabinet.profile') : redirect()->route('cabinet.login')->with('error', $error);
    }

    /** POST only: a link from another site must not log the player out */
    public function logout(): RedirectResponse
    {
        $this->auth->logout();

        return redirect()->route('cabinet.home');
    }

    /** With the security code turned on the login is not finished yet */
    private function next(): RedirectResponse
    {
        return redirect()->route(session()->has('cabinet.member') ? 'cabinet.profile' : 'cabinet.login.code');
    }
}
