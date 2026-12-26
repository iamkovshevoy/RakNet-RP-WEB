<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The profile of the forum: the photo and the biography with the decision of the moderator */
class Profile extends Model
{
    protected $table = 'profile_portal';

    protected $primaryKey = 'pp_member_id';

    public $timestamps = false;

    /** `pp_moderators_confirm`: the state of the biography */
    public const APPROVED = 0;

    public const NEW = 1;

    public const DECLINED = 2;

    public const RETURNED = 3;

    /** What the panel writes before the nick of the moderator */
    public const TITLES = [
        self::APPROVED => 'Проверил',
        self::NEW => 'Ждёт проверки',
        self::DECLINED => 'Отклонил',
        self::RETURNED => 'Отклонил на изменение',
    ];

    /** The author of the biography */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'pp_member_id', 'member_id')->select(['member_id', 'name']);
    }

    /** Who has checked the biography */
    public function moderator(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'pp_moderators_id', 'member_id')->select(['member_id', 'name', 'member_group_id']);
    }
}
