<?php

namespace App\Http\Controllers\Admin;

use App\Models\Profile;
use App\Services\Journal;
use App\Services\PanelAuth;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The check of biographies that players write about their characters */
class BiographyController
{
    /** The answer for every decision, it also goes to the journal */
    private const RESULTS = [
        Profile::APPROVED => 'Заявка одобрена',
        Profile::DECLINED => 'Заявка отклонена',
        Profile::RETURNED => 'Пользователю отправлено уведомление на изменение биографии',
    ];

    /** New biographies and those that are already checked */
    public function index(): View
    {
        $profiles = Profile::with(['member', 'moderator.group'])
            ->select(['pp_member_id', 'pp_moderators_confirm', 'pp_mod_reason', 'pp_moderators_id'])
            ->where('pp_about_me', '>', '')->where('pp_moderators_confirm', '>=', 0)->orderBy('pp_member_id')->get();

        return view('admin.bio-list', ['new' => $profiles->where('pp_moderators_confirm', Profile::NEW), 'profiles' => $profiles]);
    }

    /** The form with one new biography */
    public function edit(int $id): View
    {
        return view('admin.bio-edit', ['profile' => Profile::with('member')->where('pp_moderators_confirm', Profile::NEW)->find($id)]);
    }

    /** The answer is shown by a script of the page */
    public function review(Request $request, int $id, PanelAuth $auth, Journal $journal): string
    {
        $decision = $request->input('decision');
        $reason = $request->input('reason');
        $reason = is_string($reason) ? trim($reason) : '';
        if (! in_array($decision, ['0', '2', '3'], true)) {
            return 'Выберите действие';
        }
        $approved = $decision === '0';
        if (! $approved && $reason === '') {
            return 'Вы не заполнили поле причины отклонения';
        }
        if (mb_strlen($reason) > 255) {
            return 'Причина слишком длинная';
        }
        // The column is utf8mb3 and does not take emoji
        if (! preg_match('/^[\x{0}-\x{FFFF}]*$/u', $reason)) {
            return 'Уберите из причины смайлы и особые символы';
        }

        // Only a new biography: the decision of another administrator is not changed
        $admin = $auth->admin();
        $changed = Profile::where('pp_member_id', $id)->where('pp_about_me', '>', '')->where('pp_moderators_confirm', Profile::NEW)->update([
            'pp_moderators_confirm' => (int) $decision,
            'pp_moderators_id' => $admin->member_id,
            'pp_mod_reason' => $approved ? '' : $reason,
            'pp_check_reason' => $approved ? 0 : 1,
        ]);
        if ($changed < 1) {
            return 'Эту биографию уже проверили';
        }

        $result = self::RESULTS[(int) $decision];
        $journal->add($admin, 'panel_bio', "{$admin->name}: биография аккаунта № {$id}. {$result}".($approved ? '' : ". Причина: {$reason}"));

        return $result;
    }
}
