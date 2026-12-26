<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A group of the forum. It gives the colour of the nick and the access to the panel of the forum. */
class Group extends Model
{
    protected $table = 'groups';

    protected $primaryKey = 'g_id';

    public $timestamps = false;
}
