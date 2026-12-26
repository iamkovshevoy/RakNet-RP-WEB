<?php

namespace App\Http\Controllers\Admin;

use App\Models\Business;
use App\Models\GasStation;
use App\Models\House;
use Illuminate\View\View;

/** Lists of businesses, petrol stations and houses with their owners */
class PropertyController
{
    /** Section => model, title, titles of the table, whether it has a name */
    private const LISTS = [
        'biz' => [Business::class, 'Владельцы бизнеса', ['Номер бизнеса', 'Название бизнеса', 'Владелец', 'Номер аккаунта'], true],
        'azs' => [GasStation::class, 'Владельцы АЗС', ['Номер АЗС', 'Название АЗС', 'Владелец', 'Номер аккаунта'], true],
        'house' => [House::class, 'Владельцы Дома', ['Номер Дома', 'Владелец', 'Номер аккаунта'], false],
    ];

    public function __invoke(string $section): View
    {
        [$model, $title, $titles, $named] = self::LISTS[$section];
        $key = (new $model)->getKeyName();
        $items = $model::with('owner')->select($named ? [$key, 'Owned', 'Message'] : [$key, 'Owned'])->where($key, '>', 0)->orderBy($key)->get();

        return view('admin.property', compact('section', 'title', 'titles', 'named', 'items'));
    }
}
