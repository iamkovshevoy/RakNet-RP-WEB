# Как сделать самому

## Изменить текст на странице

1. Найдите страницу в [pages.md](pages.md), там указан шаблон.
2. Откройте файл в `resources/views` и поправьте текст.
3. Обновите страницу в браузере.

Тексты отказов («недостаточно средств») лежат не в шаблонах, а в `app/Services`.

## Добавить страницу в кабинет

Пример: «ТОП 20 по деньгам в банке».

**1. Адрес.** В `routes/cabinet.php`, в группу `TopController`:

```php
Route::get('/top/bank', 'bank')->name('top.bank');
```

**2. Метод.** В `app/Http/Controllers/Cabinet/TopController.php`:

```php
/** By the money in the bank */
public function bank(): View
{
    return view('cabinet.top-bank', ['members' => $this->best('Bank')]);
}
```

**3. Шаблон.** Файл `resources/views/cabinet/top-bank.blade.php`:

```blade
{{-- The best players by the money in the bank --}}
<x-cabinet.page title="ТОП 20 Вкладчиков">
	<x-cabinet.table :titles="['Имя игрока', 'В банке']">
		@foreach($members as $member)
			<tr>
				<td>{{ $member->name }}</td>
				<td>{{ number_format($member->Bank) }} $</td>
			</tr>
		@endforeach
	</x-cabinet.table>
</x-cabinet.page>
```

**4. Меню.** В `resources/views/components/cabinet/page.blade.php`, рядом с «Богачей»:

```blade
<li><a href="{{ route('cabinet.top.bank') }}">Вкладчиков</a></li>
```

**5. Тест.** В `tests/Feature/CabinetTest.php`:

```php
public function test_top_by_bank(): void
{
    $this->member('Bank_Player', ['Bank' => 2000000000]);
    $this->get('/top/bank')->assertOk()->assertSee('Bank_Player')->assertSee('2,000,000,000');
}
```

Если страница только для вошедших, добавьте к адресу `->middleware('player')`.

## Добавить раздел в панель

1. В `config/raknet.php`, в `sections`, впишите имя раздела и минимальный уровень: `'reports' => 3`.
2. В `routes/admin.php` добавьте адрес с `->middleware('admin:reports')`.
3. Создайте контроллер в `app/Http/Controllers/Admin` и шаблон с `@extends('layouts.main')`.
4. Добавьте строку в `resources/views/partials/menu.blade.php`: раздел, имя адреса, параметры, значок, название.
5. Если действие что-то меняет, запишите его в журнал: `$journal->add($admin, 'panel_reports', 'что сделано')`.

Меню само скроет пункт от тех, кому не хватает уровня. Но защищает раздел именно `middleware`, а не меню.

## Добавить форму

```blade
<form action="{{ route('cabinet.shop.name') }}" method="POST">
	@csrf
	<input type="text" name="name" maxlength="24">
	<button type="submit">Сменить</button>
</form>
```

- Без `@csrf` будет ошибка 419.
- `maxlength` в форме ничего не защищает: всё проверяется ещё раз в сервисе.
- Не доверяйте цене, номеру и владельцу из формы, берите их из базы.

## Добавить настройку

1. Строка в `.env` и `.env.example`: `MY_SETTING=`.
2. Строка в `config/raknet.php`: `'my_setting' => env('MY_SETTING', ''),`.
3. В коде: `config('raknet.my_setting')`.
4. Описание в [settings.md](settings.md).

## Добавить машину в R-Shop

1. Характеристики в `resources/data/shopcars.php`, порядок чисел указан в начале файла.
2. Модель и цена в таблице `veh_rub`, для распродажи и в `veh_rubax`.

## Проверить свою работу

Тесты работают только с базой `raknet_laravel_test` на 127.0.0.1, как её создать — в [README](../README.md#тесты).

```powershell
php vendor/bin/phpunit
```

Один файл:

```powershell
php vendor/bin/phpunit tests/Feature/ShopTest.php
```

Каждый тест сам создаёт игроков и после себя всё отменяет. Помощники `member()`, `admin()`, `enter()` и `play()` лежат в `tests/TestCase.php` и `tests/CabinetTestCase.php`.

Привести код к одному виду:

```powershell
php vendor/bin/pint
```

## Частые ошибки

| Что видно | Что делать |
| --- | --- |
| 404 на всех страницах | адрес в браузере не совпадает с `ADMIN_HOST` или `UCP_HOST` |
| 419 | в форме нет `@csrf` или страница открыта слишком давно |
| 500 | смотрите последние строки `storage/logs/laravel-ДАТА.log` |
| `Vite manifest not found` | выполните `npm run build` |
| `could not find driver` | включите `pdo_mysql` в `php.ini` |
| правка `.env` не действует | `php artisan config:clear`, на хостинге `config:cache` |
| правка шаблона не видна | `php artisan view:clear` |
| не приходит письмо | при `MAIL_MAILER=log` письма лежат в `storage/logs` |
| «Слишком много попыток» | подождите 15 минут, см. [accounts.md](accounts.md) |
| `This command is forbidden` | это защита базы, см. [database.md](database.md) |
