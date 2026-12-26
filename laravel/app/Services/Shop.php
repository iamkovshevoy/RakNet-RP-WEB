<?php

namespace App\Services;

use App\Mail\Letter;
use App\Models\Member;
use App\Support\GameData;
use App\Support\Refusal;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Purchases for the donate balance. Every purchase returns null or the reason of the refusal. */
class Shop
{
    /** The first change of the nick is free */
    public const NAME_PRICE = 30;

    /** `rshop`.`item` */
    private const ITEM_NUMBER = 7;

    private const ITEM_CAR = 8;

    private const NUMBER_PRICE = 40;

    /** The addition for every repeat of one digit after the second one */
    private const REPEAT_PRICE = 10;

    /** Services of the game: a call to them never reaches a player */
    private const SERVICE_NUMBERS = [888555, 999555, 222555, 333555, 999888, 555333, 444555];

    private const NUMBER_TAKEN = 'Данный номер уже кем-то используется!';

    private const NAME_TAKEN = 'Данное имя уже занято!';

    /** Seconds to wait for another purchase of the same kind */
    private const LOCK_WAIT = 5;

    public function __construct(private OfflinePlayer $players) {}

    /** @return Collection<int, object{model: int, price: int, name: string, speed: int, tank: int, consumption: float, boot: int, body: bool}> */
    public function cars(): Collection
    {
        $cars = GameData::shopCars();

        return DB::table(config('raknet.shop_sale') ? 'veh_rubax' : 'veh_rub')->where('price', '>', 0)->orderBy('id')->get(['model', 'price'])
            ->filter(fn (object $row) => isset($cars[$row->model]))->unique('model')->keyBy('model')
            ->map(function (object $row) use ($cars) {
                [$speed, $tank, $consumption, $boot, $body] = $cars[$row->model];

                return (object) (['model' => $row->model, 'price' => $row->price, 'name' => GameData::vehicleName($row->model)] + compact('speed', 'tank', 'consumption', 'boot', 'body'));
            });
    }

    /** @param int $price the price that the player has seen */
    public function buyCar(Member $member, int $model, int $price): ?string
    {
        $car = $this->cars()->get($model);
        if ($car === null) {
            return 'Выберите автомобиль';
        }
        if ($car->price !== $price) {
            return 'Цена автомобиля изменилась. Посмотрите её ещё раз.';
        }

        return $this->players->change($member->member_id, function (Member $member) use ($car) {
            $this->players->spend($member, $car->price);
            $this->record($member, self::ITEM_CAR, $car->model);
            $empty = ['vColor1', 'vColor2', 'KeyBroken', 'Locked', 'Faction', 'vInt', 'vVirt', 'CurrentPos1', 'CurrentPos2', 'CurrentPos3', 'CurrentPos4', 'Price', 'auc_member_id', 'auc_price', 'auc_start'];
            DB::table('vehicles_player')->insert(['Model' => $car->model, 'Owned' => $member->member_id, 'Fuel' => 40, 'vehicleHealth' => 1000, 'vDate' => time()] + array_fill_keys($empty, 0));
        });
    }

    /** The more often one digit repeats, the higher the price is */
    public static function numberPrice(string $number): int
    {
        return self::NUMBER_PRICE + self::REPEAT_PRICE * (max([2, ...array_values(count_chars($number, 1))]) - 2);
    }

    /** Returns null if the number can be bought */
    public function numberError(Member $member, string $number): ?string
    {
        return match (true) {
            $number === '' => 'Заполните все поля!',
            ! preg_match('/^[1-9]\d{3,7}$/D', $number) => 'Номер должен быть от 4 до 8 цифр и не может начинаться с 0!',
            $member->DonateMREAL < self::numberPrice($number) => 'На вашем счете недостаточно средств! Цена номера: '.self::numberPrice($number).' руб.',
            in_array((int) $number, self::SERVICE_NUMBERS, true) || DB::table('members')->where('Pnumber', (int) $number)->exists() => self::NUMBER_TAKEN,
            default => null,
        };
    }

    /** Buys a short phone number. All the checks are repeated under the lock. */
    public function buyNumber(Member $member, string $number): ?string
    {
        return $this->alone('number', self::NUMBER_TAKEN, fn () => $this->numberError($member, $number)
            ?? $this->players->change($member->member_id, function (Member $member) use ($number) {
                $this->players->spend($member, self::numberPrice($number));
                DB::table('members')->where('member_id', $member->member_id)->update(['Pnumber' => (int) $number]);
                $this->record($member, self::ITEM_NUMBER, 0);
            }));
    }

    /** @param string $current the present nick, typed by the player as a confirmation */
    public function changeName(Member $member, string $current, string $name): ?string
    {
        $error = match (true) {
            $current === '' || $name === '' => 'Заполните все поля!',
            $current !== $member->name => 'Неверно введено текущее имя!',
            $current === $name => 'Старое и новое имя не должны совпадать!',
            strlen($name) < 6 || strlen($name) > 24 => 'Имя должно быть от 6 до 24 символов!',
            ! preg_match('/^[a-z]+_[a-z]+$/iD', $name) => 'Имя должно быть латинскими буквами в виде Имя_Фамилия!',
            default => null,
        };
        if ($error !== null) {
            return $error;
        }

        $error = $this->alone('name', self::NAME_TAKEN, function () use ($member, $name) {
            // The sites do not see the difference between Ivan_Petrov and ivan_petrov, so both are the same nick
            $lower = strtolower($name);
            $taken = DB::table('members')->where('member_id', '<>', $member->member_id)
                ->where(fn ($query) => $query->where('members_l_username', $lower)->orWhere('members_l_display_name', $lower))->exists();

            return $taken ? self::NAME_TAKEN : $this->players->change($member->member_id, fn (Member $member) => $this->rename($member, $name, $lower));
        });
        if ($error === null) {
            Letter::toPlayer($member, 'Смена игрового имени', ['Вы сменили игровое имя.', "Старое имя: {$current}", "Новое имя: {$name}"]);
        }

        return $error;
    }

    /** Writes the nick to all the columns that the game, the forum and the sites read */
    private function rename(Member $member, string $name, string $lower): void
    {
        if ($member->cname) {
            $this->players->spend($member, self::NAME_PRICE);
        }
        DB::table('members')->where('member_id', $member->member_id)->update([
            'name' => $name,
            'members_display_name' => $name,
            'members_seo_name' => str_replace('_', '-', $lower),
            'members_l_display_name' => $lower,
            'members_l_username' => $lower,
            'cname' => 1,
        ]);
        DB::table('name')->insert(['userid' => $member->member_id, 'Newname' => $name, 'Oldname' => $member->name, 'Email' => $member->email, 'vremya' => time()]);
    }

    /** The history of purchases */
    private function record(Member $member, int $item, int $value): void
    {
        DB::table('rshop')->insert(['userid' => $member->member_id, 'name' => $member->name, 'time' => time(), 'item' => $item, 'value' => $value]);
    }

    /** Only one request at a time may check that a nick or a number is free and take it. The old cabinet uses the same locks. */
    private function alone(string $lock, string $busy, Closure $action): ?string
    {
        if (! DB::scalar('SELECT GET_LOCK(?, ?)', ["raknet_{$lock}", self::LOCK_WAIT])) {
            return $busy;
        }
        try {
            return $action();
        } finally {
            DB::scalar('SELECT RELEASE_LOCK(?)', ["raknet_{$lock}"]);
        }
    }
}
