<?php

namespace App\Http\Controllers\Admin;

use App\Services\AccountDeletion;
use App\Services\PanelAuth;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeletionController
{
    public function __construct(private AccountDeletion $deletion, private PanelAuth $auth) {}

    public function index(Request $request): View
    {
        $text = $request->isMethod('post') ? $request->input('search') : '';
        $text = is_string($text) ? trim($text) : '';

        return view('admin.deletion', ['text' => $text, 'found' => $text === '' ? null : $this->deletion->search($text), 'journal' => $this->deletion->journal()]);
    }

    public function show(int $id): View
    {
        return $this->card($id);
    }

    public function destroy(Request $request, int $id): View
    {
        $confirm = $request->input('confirm');
        $code = $request->input('code');
        if (! $this->deletion->useKey($id, $request->input('key'))) {
            return $this->card($id, 'Форма устарела или уже отправлена. Проверьте данные и подтвердите ещё раз');
        }
        $target = $this->deletion->load($id);
        if ($target !== null && (! is_string($confirm) || trim($confirm) !== $target->name)) {
            return $this->card($id, 'Ник введён неверно, аккаунт не удалён');
        }
        $error = $this->auth->confirm($this->auth->admin(), is_string($code) ? $code : '')
            ?? $this->deletion->remove($this->auth->admin(), $id);

        return $error === null ? view('admin.deletion-done', ['target' => $target, 'journal' => $this->deletion->journal()]) : $this->card($id, $error);
    }

    private function card(int $id, ?string $error = null): View
    {
        $target = $this->deletion->load($id);
        $refusal = $this->deletion->refusal($this->auth->admin(), $target);

        return view('admin.deletion-card', [
            'target' => $target,
            'refusal' => $refusal,
            'error' => $error === $refusal ? null : $error,
            'property' => $target ? $this->deletion->property($id) : null,
            'key' => $refusal === null ? $this->deletion->newKey($id) : null,
        ]);
    }
}
