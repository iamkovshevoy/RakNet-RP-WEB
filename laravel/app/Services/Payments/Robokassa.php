<?php

namespace App\Services\Payments;

use App\Models\Member;
use App\Services\DonateCodes;
use App\Support\Refusal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Payments through Robokassa. An order is written before the payment, and its code is given out by the notification only. */
class Robokassa
{
    /** The page of Robokassa that takes the form */
    public const FORM = 'https://auth.robokassa.ru/Merchant/Index.aspx';

    public function __construct(private DonateCodes $codes) {}

    /** Without the passwords anyone could sign a notification */
    public static function enabled(): bool
    {
        return self::setting('login') !== '' && self::setting('password1') !== '' && self::setting('password2') !== '';
    }

    /** @return array<string, string> fields of the payment form */
    public function order(Member $member, int $money): array
    {
        $total = DonateCodes::total($member, $money);
        // Robokassa accepts the number of an order only once
        for ($order = $member->member_id + time(); ; $order++) {
            $signature = $this->formSignature($total, (string) $order, $member->name);
            try {
                DB::table('robokassa')->insert([
                    'id_order' => $order, 'userid' => $member->member_id, 'Name' => $member->name, 'itemsCount' => $total, 'money' => $money,
                    'status' => 0, 'email' => $member->email, 'odate' => date('d.m.Y H:i'), 'tid' => $signature, 'status1' => 0,
                ]);
                break;
            } catch (UniqueConstraintViolationException) {
            }
        }

        return [
            'MerchantLogin' => self::setting('login'),
            'OutSum' => (string) $total,
            'InvId' => (string) $order,
            'Description' => "Пополнение счёта игрового аккаунта {$member->name} ID {$member->member_id}",
            'SignatureValue' => $signature,
            'Shp_item' => $member->name,
            'Culture' => 'ru',
        ];
    }

    /**
     * The notification about a paid order (ResultURL). Returns the answer that Robokassa expects.
     *
     * @param  array<mixed>  $request  as it was sent: any change breaks the signature
     */
    public function notify(array $request): string
    {
        if (! self::enabled() || ! $this->isSigned($request)) {
            return 'bad sign';
        }
        ['OutSum' => $sum, 'InvId' => $order, 'Shp_item' => $name] = $request;
        try {
            $answer = DB::transaction(fn () => $this->pay($order, $this->formSignature((float) $sum, $order, $name)));
        } catch (Refusal $refusal) {
            $answer = $refusal->getMessage();
        }
        Log::channel('payments')->info("robokassa, order {$order}, sum {$sum}: {$answer}");

        return $answer;
    }

    /** The order is locked: a simultaneous notification waits here and then sees that the code has been given out */
    private function pay(string $order, string $signature): string
    {
        // The signature of the form is kept in the order, so the sum, the number and the nick are compared at once
        $payment = DB::table('robokassa')->where('id_order', $order)->where('tid', $signature)->lockForUpdate()->first();
        if ($payment === null) {
            throw new Refusal('order not found or wrong amount');
        }
        if ($payment->status1 !== 1) {
            if (! Member::whereKey($payment->userid)->exists()) {
                throw new Refusal('account not found');
            }
            DB::table('robokassa')->where('id', $payment->id)->update(['status' => 1, 'status1' => 1]);
            $this->codes->issue($payment->userid, $payment->money);
        }

        return "OK{$order}";
    }

    /** The old cabinet signs orders in the same way: an order of one site can be paid on the other */
    private function formSignature(float $total, string $order, string $name): string
    {
        return md5(self::setting('login').':'.round($total, 2).":{$order}:".self::setting('password1').":Shp_item={$name}");
    }

    /** @param array<mixed> $request */
    private function isSigned(array $request): bool
    {
        foreach (['OutSum', 'InvId', 'Shp_item', 'SignatureValue'] as $key) {
            if (! is_string($request[$key] ?? null)) {
                return false;
            }
        }
        // Without this check the signature of a form, which starts with the login, could pass for a notification
        if (! preg_match('/^\d+(\.\d+)?$/D', $request['OutSum']) || ! preg_match('/^\d{1,11}$/D', $request['InvId'])) {
            return false;
        }
        $signature = md5("{$request['OutSum']}:{$request['InvId']}:".self::setting('password2').":Shp_item={$request['Shp_item']}");

        return hash_equals($signature, strtolower($request['SignatureValue']));
    }

    /** A key from .env. An empty string if it is not set. */
    private static function setting(string $name): string
    {
        return (string) config("raknet.robokassa.{$name}");
    }
}
