<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ban extends Model
{
    protected $table = 'banlog';

    protected $primaryKey = 'id';

    public $timestamps = false;

    public function player(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'tid', 'member_id')->select(['member_id', 'name']);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'aid', 'member_id')->select(['member_id', 'name']);
    }
}
