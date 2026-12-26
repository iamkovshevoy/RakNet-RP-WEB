<?php

namespace App\Services;

use App\Support\Cached;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Marks on the maps of petrol stations, businesses and houses */
class WorldMap
{
    /** Section in the address => title of the page */
    public const TITLES = ['azs' => 'Карта АЗС', 'biz' => 'Карта бизнесов', 'house' => 'Карта домов'];

    /** `bizzes`.`Klass` => name, icon */
    private const BUSINESSES = [
        0 => ['Бургершот', 10],
        1 => ['Пиццерия', 29],
        2 => ['Закусочная', 50],
        3 => ['Магазин', 38],
        4 => ['Клуб', 49],
        5 => ['Ферма', 56],
        6 => ['Ферма', 56],
        7 => ['Ферма', 56],
        8 => ['Ферма', 56],
        9 => ['Ферма', 56],
        10 => ['Ферма', 56],
    ];

    /** From this class on a business is a farm: other names of the prices */
    private const FIRST_FARM = 5;

    /** Cities by the number in `Gorod`. In `house` the numbers are bigger by one. */
    private const CITIES = ['Los Santos', 'San Fierro', 'Las Venturas'];

    /** Classes of houses by the number in `Klass` */
    private const HOUSES = ['Эконом', 'Эконом +', 'Средний', 'Люкс', 'Де люкс'];

    /** Pictures in public/template/cabinet/img/icons: the number is the name of the file */
    private const ICON_GAS_STATION = 47;

    private const ICON_FREE_HOUSE = 31;

    private const ICON_HOUSE = 32;

    /** @return Collection<int, object{icon: int, x: float, y: float, title: string, lines: array<int, array{0: string, 1: string|int, 2?: bool}>}> */
    public function marks(string $section): Collection
    {
        return Cached::rows("map.{$section}", fn () => match ($section) {
            'azs' => $this->gasStations(),
            'biz' => $this->businesses(),
            'house' => $this->houses(),
        });
    }

    /** A free petrol station shows its price, an owned one shows the prices of fuel */
    private function gasStations(): Collection
    {
        return $this->withOwner('bizzes_zapravki', 'id', ['Message', 'Fill_X', 'Fill_Y', 'Cena', 'Cena_Fuell_1', 'Cenapokupki', 'b2ObKolicestvo', 'Gorod'])
            ->map(fn (object $row) => $this->mark(self::ICON_GAS_STATION, $row->Fill_X, $row->Fill_Y, "Бизнес - АЗС - № {$row->id}", [
                ['Название', $row->Message],
                ...($row->owner === null ? [['Цена', $row->Cena, true]] : [
                    ['Цена за литр', $row->Cena_Fuell_1, true],
                    ['Цена за ввоз бензина', $row->Cenapokupki, true],
                    ['Кол-во топлива на АЗС', $row->b2ObKolicestvo],
                ]),
                ['Город', self::CITIES[$row->Gorod] ?? '-'],
            ]));
    }

    /** A free business shows its price, an owned one shows its prices and products */
    private function businesses(): Collection
    {
        return $this->withOwner('bizzes', 'ID', ['Message', 'EntranceX', 'EntranceY', 'BuyPrice', 'EntranceCost', 'EnterProdPrice', 'Products', 'MaxProducts', 'Klass', 'Gorod'])
            ->filter(fn (object $row) => isset(self::BUSINESSES[$row->Klass]))
            ->map(function (object $row) {
                [$name, $icon] = self::BUSINESSES[$row->Klass];
                $farm = $row->Klass >= self::FIRST_FARM;

                return $this->mark($icon, $row->EntranceX, $row->EntranceY, "Бизнес - {$name} - № {$row->ID}", [
                    ['Название', $row->Message],
                    ...($row->owner === null ? [['Цена', $row->BuyPrice, true]] : [
                        [$farm ? 'За 1 ящик урожая' : 'Цена за вход', $row->EntranceCost, true],
                        [$farm ? 'Цена закупки семян' : 'Цена закупки продуктов', $row->EnterProdPrice, true],
                        [$farm ? 'Семян на складе' : 'Продуктов', "{$row->Products} / {$row->MaxProducts}"],
                    ]),
                    ['Город', self::CITIES[$row->Gorod] ?? '-'],
                ]);
            })->values();
    }

    /** Free and owned houses have different icons */
    private function houses(): Collection
    {
        return $this->withOwner('house', 'ID', ['Entrancex', 'Entrancey', 'Value', 'Klass', 'Comnat', 'Itajey', 'Gorod', 'Garaj'])
            ->map(fn (object $row) => $this->mark($row->owner === null ? self::ICON_FREE_HOUSE : self::ICON_HOUSE, $row->Entrancex, $row->Entrancey, $row->owner === null ? 'Дом продаётся.' : 'Дом занят.', [
                ...($row->owner === null ? [['Цена', $row->Value, true]] : []),
                ['Класс', self::HOUSES[$row->Klass] ?? '-'],
                ['Комнат', $row->Comnat],
                ['Гараж', $row->Garaj ? 'Есть' : 'Отсутствует'],
                ['Этажей', $row->Itajey],
                ['Номер дома', $row->ID],
                // Houses count the cities from one
                ['Город', self::CITIES[$row->Gorod - 1] ?? '-'],
            ]));
    }

    /** Rows of the property. The owner is null for free property and for a deleted account. */
    private function withOwner(string $table, string $key, array $columns): Collection
    {
        return DB::table("{$table} as p")->leftJoin('members as m', 'm.member_id', '=', 'p.Owned')->orderBy("p.{$key}")
            ->get([...array_map(fn (string $column) => "p.{$column}", [$key, ...$columns]), 'm.member_id as owner']);
    }

    /** A line: the name, the value, whether it is money */
    private function mark(int $icon, float|string $x, float|string $y, string $title, array $lines): object
    {
        return (object) ['icon' => $icon, 'x' => (float) $x, 'y' => (float) $y, 'title' => $title, 'lines' => $lines];
    }
}
