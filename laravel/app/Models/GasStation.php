<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GasStation extends Model
{
    protected $table = 'bizzes_zapravki';

    protected $primaryKey = 'id';

    public $timestamps = false;

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'Owned', 'member_id')->select(['member_id', 'name']);
    }
}
