<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** The journal of the panel is kept together with the journal of the forum */
class Journal
{
    /** Returns the number of the record */
    public function add(Member $admin, string $do, string $note): int
    {
        return DB::table('admin_logs')->insertGetId([
            'member_id' => $admin->member_id,
            'ctime' => time(),
            'note' => $note,
            'ip_address' => request()->ip(),
            'appcomponent' => 'members',
            'module' => 'members',
            'section' => 'members',
            'do' => $do,
        ]);
    }

    /** Used when the end of the action is known: "began to delete" becomes "deleted" */
    public function rewrite(int $id, string $note): void
    {
        DB::table('admin_logs')->where('id', $id)->update(['note' => $note]);
    }

    /** How many times the administrator has done it in the last 24 hours */
    public function countToday(Member $admin, string $do): int
    {
        return DB::table('admin_logs')->where('do', $do)->where('member_id', $admin->member_id)->where('ctime', '>', time() - 86400)->count();
    }

    /** The last records about one action, new ones first */
    public function last(string $do, int $limit): Collection
    {
        return DB::table('admin_logs')->where('do', $do)->orderByDesc('id')->limit($limit)->get(['ctime', 'note', 'ip_address']);
    }
}
