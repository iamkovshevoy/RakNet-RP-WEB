<?php

/*
 * Settings of the project. What differs between computers is taken from .env, the second value of env() is the default one.
 * The code reads them only through config('raknet...'): after "php artisan config:cache" env() works in this folder alone.
 */
return [
    // The name in titles of the pages and the first year in the footer
    'project' => 'RakNet Role Play',
    'since' => 2012,

    // The site is chosen by the host of the address, without a port
    'admin_host' => env('ADMIN_HOST', 'admin.raknet.ru'),
    'ucp_host' => env('UCP_HOST', 'ucp.raknet.ru'),
    // The game asks here for the letter with the code of the registration
    'letter_host' => env('LETTER_HOST', 'mail.raknet.ru'),

    // Addresses without a slash at the end
    'forum_url' => rtrim(env('FORUM_URL', 'http://forum.raknet.ru'), '/'),
    // The common domain, like ".raknet.ru": the login of the cabinet works on the forum too. Empty: separate logins.
    'forum_cookie_domain' => env('FORUM_COOKIE_DOMAIN', ''),

    // Counters of visitors: Yandex, LiveInternet, Mail.ru. On only on the hosting.
    'counters' => (bool) env('COUNTERS', false),

    // The sale of cars in R-Shop: prices of veh_rubax instead of veh_rub
    'shop_sale' => (bool) env('SHOP_SALE', false),

    // Payment systems. While a key is empty, the system is off.
    'robokassa' => ['login' => env('ROBOKASSA_LOGIN'), 'password1' => env('ROBOKASSA_PASSWORD1'), 'password2' => env('ROBOKASSA_PASSWORD2')],
    'unitpay' => ['public_key' => env('UNITPAY_PUBLIC_KEY'), 'secret_key' => env('UNITPAY_SECRET_KEY')],

    // The same key is written in the game: src/player/auth.inc
    'letter_key' => env('LETTER_KEY'),
    // Addresses of game servers that ask for letters. This server is always allowed.
    'game_addresses' => array_filter(array_map(trim(...), explode(',', (string) env('GAME_ADDRESSES', '')))),

    // The page "Начать игру". An empty link: there is no button.
    'game_server' => env('GAME_SERVER', '5.254.105.217:7777'),
    'client_link' => 'https://www.open.mp/',
    'gta_link' => '',
    'localizer_link' => '',
    'guide_video' => 'hjqjXSGCLho',
    'vk_group' => 50017713,

    // Gets a letter about every deleted account. Empty: no letters.
    'owner_email' => env('OWNER_EMAIL', ''),

    // The folder of the forum. Needed only for the deletion of accounts, empty: the deletion is off.
    'forum_path' => env('FORUM_PATH', ''),

    // Command line PHP. Empty: found automatically.
    'php_binary' => env('PHP_CLI_PATH', ''),

    // The lowest level of the administrator for every section
    'sections' => [
        'index' => 1,
        'getban' => 1,
        'getinfo' => 1,
        'user' => 1,
        'bio' => 1,
        'param' => 6, // deletion of accounts, not lower than AccountDeletion::ADMIN_LEVEL
    ],
];
