# Сайты RakNet RP на Laravel

Админ-панель и личный кабинет ролевого сервера RakNet RP (SA-MP / open.mp). Отсюда же уходят письма с кодом при регистрации в игре. Форум IP.Board остаётся как есть.

**Стек:** PHP 8.3 или новее, Laravel 13, Blade, MySQL, Bootstrap 5, Vite. Node.js 22.12 или новее нужен только для сборки стилей и скриптов, на хостинге он не требуется.

## Что умеет

| Кабинет | Панель |
| --- | --- |
| профиль, друзья, поиск, топ, биографии | вход по паролю, коду из письма и коду безопасности |
| мониторинг и карты домов, бизнесов, АЗС | поиск и карточка игрока |
| настройки, код безопасности и его сброс | история блокировок |
| магазин R-Shop, донат-коды, аукцион транспорта | проверка биографий |
| пополнение через Robokassa и UnitPay | списки имущества с картой, удаление аккаунтов |

## Документация

| Файл | О чём |
| --- | --- |
| [docs/guide.md](docs/guide.md) | **как сделать самому**: изменить текст, добавить страницу, раздел, форму, настройку; частые ошибки |
| [docs/architecture.md](docs/architecture.md) | как устроен проект и как запрос проходит по нему |
| [docs/pages.md](docs/pages.md) | все страницы: адрес, контроллер, шаблон |
| [docs/database.md](docs/database.md) | таблицы и колонки, что можно и нельзя менять |
| [docs/accounts.md](docs/accounts.md) | вход, пароли, код безопасности, ограничение попыток, удаление аккаунта |
| [docs/money.md](docs/money.md) | R-Shop, донат-коды, оплата, аукцион |
| [docs/frontend.md](docs/frontend.md) | стили, скрипты, Bootstrap 5, библиотеки из npm и их обновление, Vite, тёмная тема |
| [docs/settings.md](docs/settings.md) | все строки `.env` и `config/raknet.php` |
| [docs/hosting.md](docs/hosting.md) | установка на хостинг, переезд со старых сайтов, обновление |
| [forum-bridge/README.md](forum-bridge/README.md) | как сайт удаляет аккаунт кодом форума |

В начале каждого класса и шаблона есть комментарий, для чего он нужен.

## Главное о базе

База общая с игрой и форумом. Поэтому:

- миграций нет, команды `migrate`, `db:wipe`, `db:seed` и `schema:*` запрещены в коде;
- подходит готовый дамп `database.sql` из корня репозитория, в нём уже есть всё нужное;
- сессии и кеш лежат в файлах: таблица `sessions` принадлежит форуму;
- данные игрока, который сейчас в игре, сайты не меняют.

## Запуск на своём компьютере

Нужны PHP, Composer, MySQL и Node.js.

**1. База.** Создайте её и загрузите дамп:

```powershell
mysql -uroot -h127.0.0.1 -e "CREATE DATABASE raknet CHARACTER SET utf8mb3"
```

```powershell
cmd /c "mysql -uroot -h127.0.0.1 --default-character-set=utf8mb4 raknet < ..\database.sql"
```

**2. Проект.**

```powershell
composer install
```

```powershell
Copy-Item .env.example .env
```

```powershell
php artisan key:generate
```

В `.env` укажите базу: `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.

**3. Стили и скрипты.**

```powershell
npm install
```

```powershell
npm run build
```

Повторяйте обе команды, когда скачали новую версию проекта: в ней могли смениться библиотеки. Если стили выглядят странно, обновите страницу через Ctrl+F5.

**4. Запуск.**

```powershell
php artisan serve
```

Сайт выбирается по адресу: кабинет открывается на `http://localhost:8000`, панель на `http://127.0.0.1:8000`.

В дампе нет игроков, аккаунт создаётся в игре. Для входа в панель у него должны быть уровень администратора (`Admin`) и код безопасности (`code`). Письма на своём компьютере не отправляются, код из письма виден в `storage/logs`.

## Где что лежит

| Папка | Содержимое |
| --- | --- |
| `routes` | адреса: `cabinet.php`, `admin.php`, `payments.php` для платёжных систем, `game.php` для игры |
| `app/Http/Controllers` | страницы: `Cabinet`, `Admin`, `Payments`, `Game` |
| `app/Http/Middleware` | проверка входа и заголовки безопасности |
| `app/Services` | правила: вход, покупки, аукцион, удаление аккаунта, журнал |
| `app/Services/Payments` | заказы, уведомления и история платежей |
| `app/Models` | таблицы базы |
| `app/Support` | пароль форума, названия из игры, проверка текста |
| `config/raknet.php` | настройки проекта и уровни доступа к разделам |
| `resources/views` | шаблоны страниц |
| `resources/css`, `resources/js`, `resources/images` | стили, скрипты и картинки для стилей, их собирает Vite |
| `resources/data` | названия машин, фракций, рангов и работ, характеристики машин R-Shop |
| `public/template` | картинки сайтов |
| `package.json` | библиотеки для браузера: jQuery 3, Bootstrap 5, DataTables 2, значки, шрифт |
| `forum-bridge` | удаление аккаунта кодом форума в отдельном процессе |
| `tests` | автотесты |
| `docs` | документация |

## Полезные команды

| Команда | Что делает |
| --- | --- |
| `npm run dev` | правки стилей, скриптов и шаблонов сразу видны в браузере |
| `npm run build` | собирает стили и скрипты, нужна перед загрузкой на хостинг |
| `php artisan route:list --except-vendor` | все адреса |
| `php artisan config:clear` | забыть сохранённые настройки, если правка `.env` не действует |
| `php artisan cache:clear` | обновить списки, которые хранятся минуту |
| `php vendor/bin/phpunit` | запустить тесты |
| `php vendor/bin/pint` | привести код к одному виду |

## Тесты

Тесты работают только с базой `raknet_laravel_test` на 127.0.0.1, другую они не тронут. Её создают один раз:

```powershell
mysql -uroot -h127.0.0.1 -e "CREATE DATABASE raknet_laravel_test CHARACTER SET utf8mb3"
```

```powershell
cmd /c "mysql -uroot -h127.0.0.1 --default-character-set=utf8mb4 raknet_laravel_test < ..\database.sql"
```

```powershell
php vendor/bin/phpunit
```

Настоящее удаление кодом форума тесты не запускают. Как проверить его, написано в [forum-bridge/README.md](forum-bridge/README.md).

## Безопасность

- `.env` не попадает в Git. Настоящие ключи и пароли вписывайте только на хостинге.
- На хостинге `APP_DEBUG=false`, иначе страница ошибки покажет подробности посторонним.
- Домены должны смотреть в папку `public`, а не в корень проекта. Если хостинг так не умеет, поможет `.htaccess` из корня: [docs/hosting.md](docs/hosting.md#если-домен-нельзя-направить-на-public).
- Проверяйте изменения на копии базы, а не на рабочей.
