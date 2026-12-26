<?php

namespace App\Http\Controllers\Cabinet;

use App\Services\Auction;
use App\Services\CabinetAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The auction of vehicles. The rules are in App\Services\Auction, here are only the pages and the messages. */
class AuctionController
{
    public function __construct(private CabinetAuth $auth, private Auction $auction) {}

    /** All the lots and the form for a new one */
    public function index(): View
    {
        $member = $this->auth->player();

        return view('cabinet.auction', ['member' => $member, 'lots' => $this->auction->lots(), 'vehicles' => $this->auction->vehicles($member)]);
    }

    /** Lots of the player: sell or take back */
    public function own(): View
    {
        return view('cabinet.auction-own', ['lots' => $this->auction->lotsOf($this->auth->player())]);
    }

    /** Puts a vehicle up for sale */
    public function open(Request $request): RedirectResponse
    {
        $error = $this->auction->open($this->auth->player(), $request->integer('vehicle'), $this->money($request, 'start'));

        return $this->result('own', $error, 'Вы успешно выставили транспорт на аукцион.', 'index');
    }

    /** A bid on a lot of another player */
    public function bid(Request $request): RedirectResponse
    {
        $error = $this->auction->bid($this->auth->player(), $request->integer('lot'), $this->money($request, 'price'));

        return $this->result('index', $error, 'Ставка принята, деньги хранятся на аукционе до продажи лота. Если продавец согласится, вы получите транспорт. Если нет или вашу ставку перебьют, деньги можно будет забрать в банкомате в игре.');
    }

    /** Takes the own lot back */
    public function withdraw(Request $request): RedirectResponse
    {
        return $this->result('own', $this->auction->withdraw($this->auth->player(), $request->integer('lot')), 'Вы успешно сняли лот с аукциона.');
    }

    /** Sells the own lot to the last bidder */
    public function sell(Request $request): RedirectResponse
    {
        return $this->result('own', $this->auction->sell($this->auth->player(), $request->integer('lot'), $this->money($request, 'price')), 'Вы успешно продали лот на аукционе. Деньги у вашего персонажа.');
    }

    /** @param ?string $refused the page for a refusal, if it is another one */
    private function result(string $page, ?string $error, string $success, ?string $refused = null): RedirectResponse
    {
        return redirect()->route('cabinet.auction.'.($error === null ? $page : $refused ?? $page))->with('result', [$error === null ? 'success' : 'danger', $error ?? $success]);
    }

    /** A sum in digits, with or without spaces and commas between them. Anything else is 0. */
    private function money(Request $request, string $name): int
    {
        $value = $request->input($name);
        $digits = is_string($value) || is_int($value) ? preg_replace('/[\s,]/u', '', (string) $value) : '';

        return preg_match('/^\d{1,10}$/D', (string) $digits) ? (int) $digits : 0;
    }
}
