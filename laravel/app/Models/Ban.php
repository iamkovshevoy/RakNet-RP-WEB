<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A record of the history of bans. The game writes it, the sites only read. */
class Ban extends Model
{
    protected $table = 'banlog';

    protected $primaryKey = 'id';

    public $timestamps = false;

    /** Who was banned. Null if the account is deleted. */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'tid', 'member_id')->select(['member_id', 'name']);
    }

    /** Who has banned */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'aid', 'member_id')->select(['member_id', 'name']);
    }
}
