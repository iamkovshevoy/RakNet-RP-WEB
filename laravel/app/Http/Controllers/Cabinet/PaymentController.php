<?php

namespace App\Http\Controllers\Cabinet;

use App\Models\Member;
use App\Services\Attempts;
use App\Services\CabinetAuth;
use App\Services\DonateCodes;
use App\Services\Payments\History;
use App\Services\Payments\Robokassa;
use App\Services\Payments\UnitPay;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController
{
    private const MONEY_MAX = 99999;

    private const ORDERS = 20;

    public function __construct(private CabinetAuth $auth) {}

    public function index(Request $request, History $history): View
    {
        $member = $this->auth->player();
        $payments = $history->of($member);

        return view('cabinet.pay', [
            'member' => $member,
            'discount' => DonateCodes::discount($member->DonateMOther),
            'payments' => $payments,
            'result' => session('result') ?? $this->returned($request),
        ]);
    }

    public function robokassa(Request $request, Robokassa $robokassa): View|RedirectResponse
    {
        abort_unless(Robokassa::enabled(), 404);

        return $this->order($request, 'Robokassa', Robokassa::FORM, 'POST', $robokassa->order(...));
    }

    public function unitpay(Request $request, UnitPay $unitpay): View|RedirectResponse
    {
        abort_unless(UnitPay::enabled(), 404);

        return $this->order($request, 'UnitPay', UnitPay::form(), 'GET', $unitpay->order(...));
    }

    /** @param Closure(Member, int): array<string, string> $fields */
    private function order(Request $request, string $system, string $form, string $method, Closure $fields): View|RedirectResponse
    {
        $member = $this->auth->player();
        $money = $request->input('money');
        $error = match (true) {
            ! is_string($money) || ! preg_match('/^[1-9]\d{0,4}$/D', $money) => 'Введите сумму от 1 до '.number_format(self::MONEY_MAX).' руб.',
            ! app(Attempts::class)->take('order', $member->member_id, self::ORDERS) => 'Слишком много заказов подряд. Повторите через 15 минут.',
            default => null,
        };
        if ($error !== null) {
            return redirect()->route('cabinet.pay')->with('result', ['danger', $error]);
        }

        return view('cabinet.pay-order', ['member' => $member, 'system' => $system, 'form' => $form, 'method' => $method, 'money' => (int) $money, 'total' => DonateCodes::total($member, (int) $money), 'fields' => $fields($member, (int) $money)]);
    }

    /**
     * The player has come back from the payment system. The address can be opened by anyone, so it gives out nothing.
     *
     * @return ?array{string, string}
     */
    private function returned(Request $request): ?array
    {
        return match ($request->query('state')) {
            'paid' => ['info', 'Спасибо! Донат-код появится в разделе «Донат-коды», когда платёжная система подтвердит оплату. Обычно это несколько минут.'],
            'failed' => ['warning', 'Оплата не прошла или вы от неё отказались.'],
            default => null,
        };
    }
}
