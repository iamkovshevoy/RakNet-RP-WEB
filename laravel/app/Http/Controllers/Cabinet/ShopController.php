<?php

namespace App\Http\Controllers\Cabinet;

use App\Services\CabinetAuth;
use App\Services\Shop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** R-Shop: cars, short phone numbers and the change of the nick. The rules are in App\Services\Shop. */
class ShopController
{
    public function __construct(private CabinetAuth $auth, private Shop $shop) {}

    /** All the goods on one page */
    public function index(): View
    {
        return view('cabinet.shop', ['member' => $this->auth->player(), 'cars' => $this->shop->cars()->sortBy('name')]);
    }

    /** Buys a car. The price from the page is sent back, so the player pays what was shown. */
    public function car(Request $request): RedirectResponse
    {
        return $this->result($this->shop->buyCar($this->auth->player(), $request->integer('model'), $request->integer('price')), 'Вы успешно приобрели автомобиль.');
    }

    /** Buys a phone number */
    public function number(Request $request): RedirectResponse
    {
        return $this->result($this->shop->buyNumber($this->auth->player(), $this->text($request, 'number')), 'Вы успешно приобрели короткий номер.');
    }

    /** Tells whether a number is free and what it costs. Buys nothing. */
    public function checkNumber(Request $request): RedirectResponse
    {
        $number = $this->text($request, 'number');
        $error = $this->shop->numberError($this->auth->player(), $number);

        return $this->result($error, "Номер {$number} свободен. Цена: ".Shop::numberPrice($number).' руб.')->with('number', $number);
    }

    /** Changes the nick */
    public function name(Request $request): RedirectResponse
    {
        return $this->result($this->shop->changeName($this->auth->player(), $this->text($request, 'oname'), $this->text($request, 'name')), 'Вы успешно сменили игровое имя. Теперь входите с ним в игру, на форум и на сайт.');
    }

    /** Back to the shop with the refusal or with the success */
    private function result(?string $error, string $success): RedirectResponse
    {
        return redirect()->route('cabinet.shop')->with('result', [$error === null ? 'success' : 'danger', $error ?? $success]);
    }

    /** A field of a form. An array in place of the text is taken as an empty one. */
    private function text(Request $request, string $name): string
    {
        $value = $request->input($name);

        return is_string($value) ? trim($value) : '';
    }
}
