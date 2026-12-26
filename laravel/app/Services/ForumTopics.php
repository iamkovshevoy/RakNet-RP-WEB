<?php

namespace App\Services;

use App\Support\Cached;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** The latest topics of the forums that a guest can read */
class ForumTopics
{
    /** Group of the forum for visitors without an account */
    private const GUEST_GROUP = 2;

    /** A protection from sections that are nested in a circle */
    private const DEPTH = 20;

    /** @return Collection<int, object> */
    public function latest(int $count): Collection
    {
        return Cached::rows("topics.{$count}", fn () => DB::table('topics')->whereIn('forum_id', $this->open())
            ->where('approved', 1)->where('tdelete_time', 0)->where('state', '<>', 'link')
            ->orderByDesc('last_post')->limit($count)->get(['tid', 'title', 'posts', 'last_post']));
    }

    /**
     * Numbers of the forums where a guest sees and reads the topics
     *
     * @return array<int, int>
     */
    private function open(): array
    {
        $masks = ['*', ...$this->list(DB::table('groups')->where('g_id', self::GUEST_GROUP)->value('g_perm_id'))];
        $forums = DB::table('forums as f')->join('permission_index as p', 'p.perm_type_id', '=', 'f.id')
            ->where('p.app', 'forums')->where('p.perm_type', 'forum')
            ->get(['f.id', 'f.parent_id', 'f.password', 'f.min_posts_view', 'f.can_view_others', 'p.perm_view', 'p.perm_2'])->keyBy('id');

        $visible = fn (?object $forum) => $forum !== null && (string) $forum->password === '' && $forum->min_posts_view <= 0 && $forum->can_view_others
            && array_intersect($masks, $this->list($forum->perm_view));

        return $forums->filter(function (object $forum) use ($forums, $masks, $visible) {
            if (! $visible($forum) || ! array_intersect($masks, $this->list($forum->perm_2))) {
                return false;
            }
            // A closed section hides everything inside of it
            $parent = $forum->parent_id;
            for ($depth = 0; $parent > 0 && $depth < self::DEPTH; $depth++) {
                if (! $visible($forums->get($parent))) {
                    return false;
                }
                $parent = $forums->get($parent)->parent_id;
            }

            return true;
        })->keys()->all();
    }

    /**
     * The forum keeps groups as text with commas
     *
     * @return array<int, string>
     */
    private function list(?string $masks): array
    {
        return array_filter(explode(',', (string) $masks), 'strlen');
    }
}
