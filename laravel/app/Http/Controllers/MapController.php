<?php

namespace App\Http\Controllers;

use App\Services\WorldMap;
use Illuminate\View\View;

/** The map itself, without the menu. The pages of the panel and the cabinet show it in a frame. */
class MapController
{
    public function __invoke(string $section, WorldMap $map): View
    {
        return view('map', ['title' => WorldMap::TITLES[$section], 'marks' => $map->marks($section)]);
    }
}
