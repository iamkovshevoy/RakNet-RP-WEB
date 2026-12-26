<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A house of the game */
class House extends Model
{
    protected $table = 'house';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    /** Null for a free house: `Owned` is -1 then */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'Owned', 'member_id')->select(['member_id', 'name']);
    }
}
