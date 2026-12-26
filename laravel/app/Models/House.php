<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class House extends Model
{
    protected $table = 'house';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'Owned', 'member_id')->select(['member_id', 'name']);
    }
}
