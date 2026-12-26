<?php

namespace App\Http\Controllers\Cabinet;

use App\Models\Member;
use App\Services\CabinetAuth;
use App\Services\DonateCodes;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Donate codes: activate or give to a friend */
class CodeController
{
    public function __construct(private CabinetAuth $auth, private DonateCodes $codes) {}

    /** Codes of the player and the list of friends */
    public function index(): View
    {
        $member = $this->auth->player();

        return view('cabinet.codes', ['member' => $member, 'codes' => $this->codes->of($member), 'friends' => $this->codes->friends($member)]);
    }

    /** The value of the code goes to the donate balance */
    public function activate(Request $request): RedirectResponse
    {
        return $this->result($request, 'активировали', fn (Member $member, int $code) => $this->codes->activate($member, $code));
    }

    /** The code moves to a friend */
    public function give(Request $request): RedirectResponse
    {
        return $this->result($request, 'подарили', fn (Member $member, int $code) => $this->codes->give($member, $code, $request->integer('friend')));
    }

    /**
     * Both actions show the value of the code, so it is read before the code is gone
     *
     * @param  Closure(Member, int): ?string  $action
     */
    private function result(Request $request, string $done, Closure $action): RedirectResponse
    {
        $member = $this->auth->player();
        $id = $request->integer('code');
        $money = $this->codes->of($member)->firstWhere('id', $id)?->money;
        $error = $action($member, $id);

        return redirect()->route('cabinet.codes')->with('result', [$error === null ? 'success' : 'danger', $error ?? "Вы успешно {$done} донат-код на сумму {$money} руб."]);
    }
}
