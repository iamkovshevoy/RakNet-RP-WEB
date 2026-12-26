<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    protected $table = 'profile_portal';

    protected $primaryKey = 'pp_member_id';

    public $timestamps = false;

    public const APPROVED = 0;

    public const NEW = 1;

    public const DECLINED = 2;

    public const RETURNED = 3;

    public const TITLES = [
        self::APPROVED => 'Проверил',
        self::NEW => 'Ждёт проверки',
        self::DECLINED => 'Отклонил',
        self::RETURNED => 'Отклонил на изменение',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'pp_member_id', 'member_id')->select(['member_id', 'name']);
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'pp_moderators_id', 'member_id')->select(['member_id', 'name', 'member_group_id']);
    }
}
