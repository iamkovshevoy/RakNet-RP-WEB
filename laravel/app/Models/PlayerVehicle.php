<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A vehicle of a player. A vehicle on the auction is in `veh_auction` and not here. */
class PlayerVehicle extends Model
{
    protected $table = 'vehicles_player';

    protected $primaryKey = 'ID';

    public $timestamps = false;
}
