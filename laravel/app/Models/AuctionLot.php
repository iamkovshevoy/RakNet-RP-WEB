<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuctionLot extends Model
{
    protected $table = 'veh_auction';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    /** The next bid must be higher than this one */
    public function price(): int
    {
        return $this->auc_member_id ? $this->auc_price : $this->auc_start;
    }
}
