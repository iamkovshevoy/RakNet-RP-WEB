<?php

namespace App\Services;

use App\Mail\Letter;
use App\Models\AuctionLot;
use App\Models\Business;
use App\Models\GasStation;
use App\Models\House;
use App\Models\Member;
use App\Models\PlayerVehicle;
use App\Support\Text;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Deleting an account for good: the member of the forum, the property in the game, the lots and the bids.
 * The history stays: bans, transfers, payments, purchases, logins, topics and posts of the forum.
 * The deletion itself is done by the code of the forum, see ForumProcess and forum-bridge/delete-member.php.
 */
class AccountDeletion
{
    /** The lowest level that may delete accounts. The section "param" in config/raknet.php must not be lower. */
    public const ADMIN_LEVEL = 6;

    /** The game keeps the owner in memory and frees the property of a missing account at the daily restart */
    public const RESTART_TIME = '05:06';

    // A stolen entrance to the panel must not be enough to delete everybody
    /** Deletions of one administrator in 24 hours */
    private const DAY_LIMIT = 10;

    /** The most rows that one search shows */
    private const SEARCH_LIMIT = 50;

    /** Records of the journal under the form */
    private const LOG_LIMIT = 20;

    /** Name of the action in `admin_logs`, the old panel writes the same one */
    private const JOURNAL = 'delete_account';

    /** Without transactions a broken deletion would leave the account without its property */
    private const TRANSACTION_TABLES = ['members', 'house', 'bizzes', 'bizzes_zapravki', 'vehicles_player', 'veh_auction', 'cash_back', 'dcode', 'confirm_link', 'site_emails', 'likes'];

    public function __construct(private Journal $journal, private ForumProcess $forum) {}

    /** The rules are the same for the page and for the deletion itself. Null: may be deleted. */
    public function refusal(Member $admin, ?Member $target): ?string
    {
        return match (true) {
            $admin->Admin < self::ADMIN_LEVEL => 'Удалять аккаунты могут администраторы с '.self::ADMIN_LEVEL.' уровня',
            $target === null => 'Аккаунт не найден. Возможно, он уже удалён',
            $target->member_id === $admin->member_id => 'Нельзя удалить собственный аккаунт',
            $target->Admin >= $admin->Admin => 'Нельзя удалить администратора своего или более высокого уровня',
            $target->hasForumPanel() && ! $admin->hasForumPanel() => 'У игрока есть доступ в админку форума. Удалить его может только администратор с таким же доступом',
            $target->Online !== 0 => 'Игрок сейчас в игре. Дождитесь его выхода и повторите',
            default => null,
        };
    }

    /** Only the columns that the card and the journal show */
    public function load(int $id): ?Member
    {
        return Member::with('group')->find($id, ['member_id', 'name', 'member_group_id', 'Admin', 'Online', 'Level', 'Cash', 'Bank', 'DonateMREAL', 'posts', 'joined']);
    }

    /** By the number or by a part of the nick */
    public function search(string $text): Collection
    {
        $query = Member::select(['member_id', 'name', 'Level', 'Admin', 'Online']);
        if (ctype_digit($text)) {
            return $query->where('member_id', $text)->get();
        }
        if (! Text::fitsGame($text)) {
            return collect();
        }

        return $query->where('members_l_username', 'like', Text::mask(strtolower($text)))->orderBy('name')->limit(self::SEARCH_LIMIT)->get();
    }

    /** What the account has. Read again right before the deletion. */
    public function property(int $id): array
    {
        return [
            'house' => House::where('Owned', $id)->orderBy('ID')->pluck('ID'),
            'bizzes' => Business::where('Owned', $id)->orderBy('ID')->pluck('ID'),
            'azs' => GasStation::where('Owned', $id)->orderBy('id')->pluck('id'),
            'vehicles' => PlayerVehicle::where('Owned', $id)->orderBy('ID')->get(['ID', 'Model']),
            'lots' => AuctionLot::where('Owned', $id)->orderBy('ID')->get(['ID', 'Model']),
            'bids' => AuctionLot::where('auc_member_id', $id)->orderBy('ID')->get(['ID', 'Model']),
            'cash_back' => (int) DB::table('cash_back')->where('c_member_id', $id)->sum('c_cash'),
            'codes' => (int) DB::table('dcode')
                ->where(fn ($own) => $own->where('member', $id)->where('give', 0))
                ->orWhere(fn ($gift) => $gift->where('to_id', $id)->where('give', 1))->sum('money'),
            'ban' => (int) DB::table('banlog')->where('tid', $id)->max('udate'),
        ];
    }

    /** Every page with the form gives a new key. It works once and only for this account. */
    public function newKey(int $id): string
    {
        $key = bin2hex(random_bytes(32));
        session()->put("deletion.{$id}", $key);

        return $key;
    }

    /** Takes the key out of the session, so the same form cannot be sent twice */
    public function useKey(int $id, mixed $key): bool
    {
        $saved = session()->pull("deletion.{$id}");

        return is_string($key) && is_string($saved) && hash_equals($saved, $key);
    }

    /** Returns null or the reason of the refusal */
    public function remove(Member $admin, int $id): ?string
    {
        $lock = Cache::lock('account-deletion', 300);
        if (! $lock->get()) {
            return 'Сейчас удаляется другой аккаунт. Повторите через минуту';
        }
        try {
            return $this->removeLocked($admin, $id);
        } finally {
            $lock->release();
        }
    }

    /** The last deletions, shown under the form */
    public function journal(): Collection
    {
        return $this->journal->last(self::JOURNAL, self::LOG_LIMIT);
    }

    /** All the checks once more, then the deletion. Runs under the lock of remove(). */
    private function removeLocked(Member $admin, int $id): ?string
    {
        $target = $this->load($id);
        $refusal = $this->refusal($admin, $target);
        if ($refusal !== null) {
            return $refusal;
        }
        if ($this->journal->countToday($admin, self::JOURNAL) >= self::DAY_LIMIT) {
            return 'За сутки можно удалить не больше '.self::DAY_LIMIT.' аккаунтов';
        }
        if (! $this->forum->ready()) {
            return 'Удаление не настроено: не указана папка форума';
        }
        if ($this->tablesWithoutTransactions() !== []) {
            return 'Удаление выключено: таблицы игры должны быть InnoDB, как в database.sql';
        }

        // The journal is written before the deletion: a trace stays even if it breaks off
        $property = $this->property($id);
        $log = $this->journal->add($admin, self::JOURNAL, $this->note("{$admin->name} начал удалять", $target, $property));
        $error = $this->forum->deleteMember($id, $admin->Admin, $admin->hasForumPanel());
        if ($error !== null) {
            Log::error("Account deletion {$id}: {$error}");

            return $this->load($id) !== null
                ? 'Удаление прервано: игрок вошёл в игру или произошла ошибка. Подробности в журнале ошибок сайта'
                : 'Аккаунт удалён, но чистка форума завершилась с ошибкой. Подробности в журнале ошибок сайта';
        }

        $note = $this->note("{$admin->name} удалил", $target, $property);
        $this->journal->rewrite($log, $note);
        $this->tellOwner($note);

        return null;
    }

    /** The owner learns about every deletion. A letter that was not sent does not cancel it. */
    private function tellOwner(string $note): void
    {
        $email = (string) config('raknet.owner_email');
        if ($email === '') {
            return;
        }
        try {
            Mail::to($email)->send(new Letter('Удаление аккаунта', [$note], (string) request()->ip()));
        } catch (Throwable $error) {
            report($error);
        }
    }

    /** @return array<int, string> */
    private function tablesWithoutTransactions(): array
    {
        return DB::table('information_schema.TABLES')->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->whereIn('TABLE_NAME', self::TRANSACTION_TABLES)->where('ENGINE', '<>', 'InnoDB')->pluck('TABLE_NAME')->all();
    }

    /** One line of the journal: everything that would be needed to give the property back by hand */
    private function note(string $start, Member $target, array $property): string
    {
        return "{$start} аккаунт {$target->name} (№ {$target->member_id})."
            .' Дома: '.Text::numbers($property['house']).'. Бизнесы: '.Text::numbers($property['bizzes']).'. АЗС: '.Text::numbers($property['azs'])
            .'. Транспорт: '.count($property['vehicles']).'. Лоты: '.count($property['lots']).'.'
            ." Деньги: {$target->Cash} / {$target->Bank}. Донат: {$target->DonateMREAL}.";
    }
}
