<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A business of the game: a shop, a club or a farm. `Klass` is its kind, see App\Services\WorldMap. */
class Business extends Model
{
    protected $table = 'bizzes';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    /** Null for a free business: `Owned` is -1 then */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'Owned', 'member_id')->select(['member_id', 'name']);
    }
}
