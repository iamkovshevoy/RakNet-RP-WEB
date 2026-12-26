<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerVehicle extends Model
{
    protected $table = 'vehicles_player';

    protected $primaryKey = 'ID';

    public $timestamps = false;
}
