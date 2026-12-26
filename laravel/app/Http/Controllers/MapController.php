<?php

namespace App\Http\Controllers;

use App\Services\WorldMap;
use Illuminate\View\View;

class MapController
{
    public function __invoke(string $section, WorldMap $map): View
    {
        return view('map', ['title' => WorldMap::TITLES[$section], 'marks' => $map->marks($section)]);
    }
}
