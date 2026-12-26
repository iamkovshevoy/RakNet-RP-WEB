<?php

namespace App\Services\Payments;

use App\Models\Member;
use App\Services\DonateCodes;
use App\Support\Refusal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Payments through UnitPay: https://help.unitpay.ru/en/payments/payment-handler */
class UnitPay
{
    /** The public key is added to this address */
    private const FORM = 'https://unitpay.ru/pay/';

    private const CURRENCY = 'RUB';

    /** Stands between the values in the text that is signed */
    private const SEPARATOR = '{up}';

    public function __construct(private DonateCodes $codes) {}

    /** Without the secret key anyone could sign a notification */
    public static function enabled(): bool
    {
        return self::setting('public_key') !== '' && self::setting('secret_key') !== '';
    }

    /** Address of the payment page */
    public static function form(): string
    {
        return self::FORM.self::setting('public_key');
    }

    /** @return array<string, string> fields of the payment form */
    public function order(Member $member, int $money): array
    {
        // The signature takes the values in this order
        $fields = [
            'account' => (string) $member->member_id,
            'currency' => self::CURRENCY,
            'desc' => "Пополнение счёта игрового аккаунта {$member->name} #{$member->member_id}",
            'sum' => (string) DonateCodes::total($member, $money),
        ];

        return $fields + ['signature' => $this->hash($fields)];
    }

    /**
     * The handler of notifications.
     *
     * @param  array<mixed>  $params  as they were sent: any change breaks the signature
     * @return array{result: array{message: string}}|array{error: array{message: string}}
     */
    public function notify(string $method, array $params): array
    {
        if (! self::enabled() || ! $this->isSigned($method, $params)) {
            return ['error' => ['message' => 'Incorrect digital signature']];
        }
        try {
            $answer = ['result' => ['message' => match ($method) {
                'check' => $this->check($params),
                'pay' => $this->pay($params),
                // Not the final state: a payment can still come after it
                'error' => 'ERROR is received',
                default => throw new Refusal('Method is not supported'),
            }]];
        } catch (Refusal $refusal) {
            $answer = ['error' => ['message' => $refusal->getMessage()]];
        }
        Log::channel('payments')->info('unitpay, '.$method.', payment '.($params['unitpayId'] ?? '-').', sum '.($params['orderSum'] ?? '-').': '.current($answer)['message']);

        return $answer;
    }

    /**
     * UnitPay asks whether the payment can be taken. Nothing is given out here.
     *
     * @param  array<string, string>  $params
     */
    private function check(array $params): string
    {
        $this->open($params);

        return 'CHECK is successful';
    }

    /**
     * The code is given out in the same transaction with the status: two notifications cannot give two codes,
     * and a failure leaves the payment for the next try.
     *
     * @param  array<string, string>  $params
     */
    private function pay(array $params): string
    {
        $payment = $this->open($params);

        return DB::transaction(function () use ($payment) {
            if (! DB::table('unitpay_payments')->where('id', $payment->id)->where('status', 0)->update(['status' => 1, 'dateComplete' => now()])) {
                return 'Payment has already been paid';
            }
            $this->codes->issue((int) $payment->account, $payment->itemsCount);

            return 'PAY is successful';
        });
    }

    /**
     * Finds the payment or writes a new one
     *
     * @param  array<string, string>  $params
     */
    private function open(array $params): object
    {
        foreach (['unitpayId', 'account', 'orderSum', 'orderCurrency'] as $key) {
            if (($params[$key] ?? '') === '') {
                throw new Refusal('Invalid request');
            }
        }
        if ($params['orderCurrency'] !== self::CURRENCY) {
            throw new Refusal('Wrong currency');
        }
        if (! preg_match('/^\d{1,8}(\.\d+)?$/D', $params['orderSum'])) {
            throw new Refusal('Wrong sum');
        }
        $member = preg_match('/^[1-9]\d{0,9}$/D', $params['account']) ? Member::find((int) $params['account'], ['member_id', 'DonateMOther']) : null;
        if ($member === null) {
            throw new Refusal('Character not found');
        }
        $money = DonateCodes::money($member, (float) $params['orderSum']);
        if ($money <= 0) {
            throw new Refusal('The sum is too small');
        }

        // The number of the payment is unique, so a repeated request changes nothing
        DB::table('unitpay_payments')->insertOrIgnore([
            'unitpayId' => $params['unitpayId'], 'account' => $params['account'], 'sum' => $params['orderSum'], 'itemsCount' => $money, 'dateCreate' => now(), 'status' => 0,
        ]);
        $payment = DB::table('unitpay_payments')->where('unitpayId', $params['unitpayId'])->first();
        if ($payment === null || $payment->account !== $params['account'] || abs($payment->sum - (float) $params['orderSum']) > 0.01) {
            throw new Refusal('The payment has other data');
        }

        return $payment;
    }

    /**
     * The method, then the values sorted by their names, then the secret key
     *
     * @param  array<mixed>  $params
     */
    private function isSigned(string $method, array $params): bool
    {
        if ($params !== array_filter($params, is_string(...)) || ! isset($params['signature'])) {
            return false;
        }
        $signature = $params['signature'];
        unset($params['signature']);
        ksort($params, SORT_STRING);

        return hash_equals($this->hash([$method, ...array_values($params)]), $signature);
    }

    /**
     * SHA-256 of the values and the secret key
     *
     * @param  array<string>  $values
     */
    private function hash(array $values): string
    {
        return hash('sha256', implode(self::SEPARATOR, [...array_values($values), self::setting('secret_key')]));
    }

    /** A key from .env. An empty string if it is not set. */
    private static function setting(string $name): string
    {
        return (string) config("raknet.unitpay.{$name}");
    }
}
