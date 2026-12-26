<?php

namespace App\Http\Controllers\Payments;

use App\Services\Payments\Robokassa;
use App\Services\Payments\UnitPay;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Addresses that are written in the settings of the payment systems. They are the same as on the old site. */
class NotificationController
{
    /** Values of "stage" in the addresses of the old site */
    private const SUCCESS = '1';

    private const FAIL = '2';

    private const RESULT = '3';

    /** One address for the notification and for the return of the player, chosen by "stage" or by the name of the page */
    public function robokassa(Request $request, Robokassa $robokassa, ?string $page = null): Response|RedirectResponse
    {
        $stage = match ($page) {
            null, 'index.php' => $request->query('stage'),
            'result.php' => self::RESULT,
            default => $page,
        };

        return match ($stage) {
            self::RESULT => response($robokassa->notify($request->all()))->header('Content-Type', 'text/plain; charset=UTF-8'),
            self::SUCCESS => $this->back('paid'),
            self::FAIL => $this->back('failed'),
            default => abort(404),
        };
    }

    /** UnitPay sends "method" and "params" in the address and waits for JSON */
    public function unitpay(Request $request, UnitPay $unitpay): JsonResponse
    {
        $method = $request->query('method');
        $params = $request->query('params');

        return response()->json($unitpay->notify(is_string($method) ? $method : '', is_array($params) ? $params : []));
    }

    /** The player has come back after the payment */
    public function unitpaySuccess(): RedirectResponse
    {
        return $this->back('paid');
    }

    /** The player has come back without the payment */
    public function unitpayFail(): RedirectResponse
    {
        return $this->back('failed');
    }

    /** Only a message. The code is given out by the notification, never by the return of the player. */
    private function back(string $state): RedirectResponse
    {
        return redirect()->route('cabinet.pay', ['state' => $state]);
    }
}
