<?php

namespace App\Models;

use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

/** An account of the game, the forum and the sites. The columns are read by the game: never rename them. */
class Member extends Model
{
    /** Slots of the inventory: columns P0–P47 keep the item, V0–V47 the amount */
    public const INVENTORY_SIZE = 48;

    /** `profile_setup`: whether others may see the profile */
    public const PROFILE_OPEN = 1;

    /** `profile_setup`: nobody else sees the profile */
    public const PROFILE_CLOSED = 2;

    protected $table = 'members';

    protected $primaryKey = 'member_id';

    public $timestamps = false;

    protected $hidden = ['members_pass_hash', 'members_pass_salt', 'members_pass_bcrypt', 'member_login_key', 'code', 'hash', 'uhash', 'email'];

    /** The group of the forum */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'member_group_id', 'g_id')->select(['g_id', 'prefix', 'suffix', 'g_access_cp']);
    }

    /**
     * Players with this part in the nick, in the order of nicks. The numbers are found in the index of the column,
     * and only the rows that will be shown are read from the table: it is wide, reading all of it takes long.
     *
     * @param  string  $column  `members_l_username` or `members_l_display_name`: both have an index
     */
    public static function byNick(string $column, string $part, int $limit, string $number = ''): Builder
    {
        $found = DB::table('members')->select('member_id as found_id')->where($column, 'like', Text::mask(strtolower($part)))
            ->when($number !== '', fn ($query) => $query->where('member_id', 'like', Text::mask($number)))
            ->orderBy($column)->limit($limit);

        return self::query()->joinSub($found, 'found', 'found.found_id', '=', 'members.member_id')->orderBy('members.name');
    }

    /** The nick in the colour of the group. The prefix and the suffix are HTML from the settings of the forum. */
    public function styled(?string $name = null): HtmlString
    {
        return new HtmlString($this->group?->prefix.e($name ?? $this->name).$this->group?->suffix);
    }

    /** The key that the forum asks for in the links of actions. It works only for the player who is logged in on the forum. */
    public function forumKey(): string
    {
        return md5($this->email.'&'.$this->member_login_key.'&'.$this->joined);
    }

    /** Whether the account can open the panel of the forum */
    public function hasForumPanel(): bool
    {
        return (bool) $this->group?->g_access_cp;
    }

    /**
     * All the slots in their order. An unknown item is null.
     *
     * @return array<int, array{item: ?object, amount: int}>
     */
    public function inventory(): array
    {
        $ids = array_map(fn (int $slot) => (int) $this->{"P{$slot}"}, range(0, self::INVENTORY_SIZE - 1));
        $items = DB::table('inventar')->whereIn('id', array_unique($ids))->get(['id', 'realobjekt', 'descriptionobjekt'])->keyBy('id');

        return array_map(fn (int $id, int $slot) => ['item' => $items->get($id), 'amount' => (int) $this->{"V{$slot}"}], $ids, array_keys($ids));
    }
}
