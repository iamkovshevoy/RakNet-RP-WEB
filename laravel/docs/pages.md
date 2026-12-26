# Страницы и адреса

Полный список всегда можно получить командой:

```powershell
php artisan route:list --except-vendor
```

Контроллеры лежат в `app/Http/Controllers`, шаблоны в `resources/views`.

## Кабинет

| Адрес | Страница | Контроллер | Шаблон | Кому |
| --- | --- | --- | --- | --- |
| `/` | главная | `Cabinet/HomeController` | `cabinet/home` | всем |
| `/login`, `/login/code` | вход, код безопасности | `Cabinet/LoginController` | `cabinet/login`, `code` | всем |
| `/forgot`, `/confirm/ключ` | сброс кода безопасности | `Cabinet/CodeResetController` | `cabinet/forgot`, `message` | после ввода пароля |
| `/user` | свой профиль | `Cabinet/ProfileController` | `cabinet/profile-own` | игроку |
| `/user/view/номер` | чужой профиль | `Cabinet/ProfileController` | `cabinet/profile-other` | всем |
| `/settings` | настройки | `Cabinet/SettingsController` | `cabinet/settings` | игроку |
| `/pay` | пополнение счёта | `Cabinet/PaymentController` | `cabinet/pay`, `pay-order` | игроку |
| `/shop` | R-Shop | `Cabinet/ShopController` | `cabinet/shop` | игроку |
| `/codes` | донат-коды | `Cabinet/CodeController` | `cabinet/codes` | игроку |
| `/auction/auto`, `/auction/my` | аукцион, мои лоты | `Cabinet/AuctionController` | `cabinet/auction`, `auction-own` | игроку |
| `/friends` | друзья | `Cabinet/FriendController` | `cabinet/friends`, `friends-found` | игроку |
| `/search` | поиск игроков | `Cabinet/SearchController` | `cabinet/search` | всем |
| `/bio`, `/bio/view/номер` | биографии | `Cabinet/BiographyController` | `cabinet/bio-list`, `bio` | всем |
| `/top/rich`, `/top/level` | топ 20 | `Cabinet/TopController` | `cabinet/top-rich`, `top-level` | всем |
| `/info/start` | начать игру | нет, сразу шаблон | `cabinet/start` | всем |
| `/info/online` | кто в игре | `Cabinet/MonitorController` | `cabinet/online` | всем |
| `/info/fuel`, `/info/bussines`, `/info/house` | карты | `Cabinet/MonitorController` | `cabinet/map` | всем |
| `/map/azs`, `/map/biz`, `/map/house` | сама карта в рамке | `MapController` | `map` | всем |

Адреса прежние, поэтому старые ссылки на форуме работают. Слово `bussines` с ошибкой тоже осталось из старого кабинета.

## Панель

Раздел — это имя из `config/raknet.php`, `sections`. Число рядом с ним задаёт минимальный уровень администратора.

| Адрес | Страница | Раздел | Контроллер | Шаблон |
| --- | --- | --- | --- | --- |
| `/login`, `/login/code` | вход | — | `Admin/LoginController` | `admin/login`, `codes` |
| `/` | главная | `index` | `Admin/HomeController` | `admin/home` |
| `/getban/my`, `/getban/all` | блокировки | `getban` | `Admin/BanController` | `admin/bans-my`, `bans-all` |
| `/bio`, `/bio/edit/номер` | проверка биографий | `bio` | `Admin/BiographyController` | `admin/bio-list`, `bio-edit` |
| `/user/view`, `/user/view/номер` | поиск и карточка игрока | `user` | `Admin/UserController` | `admin/users`, `users-found`, `user` |
| `/getinfo/biz`, `azs`, `house` | имущество и карта | `getinfo` | `Admin/PropertyController` | `admin/property` |
| `/param/del`, `/param/del/номер` | удаление аккаунтов | `param` | `Admin/DeletionController` | `admin/deletion`, `deletion-card`, `deletion-done` |

## Адреса для программ

| Адрес | Кто обращается | Контроллер |
| --- | --- | --- |
| `/payment/result.php` | Robokassa | `Payments/NotificationController` |
| `/payments/index.php` | UnitPay | `Payments/NotificationController` |
| `/mail.php` на домене писем | игровой сервер | `Game/EmailCodeController` |

Файлов с такими именами нет, адреса обрабатывает Laravel.

## Общие части страниц

- `layouts/main` — панель с меню, `layouts/lock` — страница без меню: вход в панель и ошибки.
- `components/cabinet/page` — страница кабинета целиком: шапка, меню, подвал.
- `components` — кирпичики с тегом `<x-...>`: таблица, сообщение, окно.
- `partials` — куски, которые подключаются через `@include`. Скрипты страниц лежат отдельно, в `resources/js`.

В первой строке каждого шаблона написано, что в нём.
