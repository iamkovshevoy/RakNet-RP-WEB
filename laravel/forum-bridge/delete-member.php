<?php

/**
 * Deletes one account with the code of the forum, everything in one transaction. Started only by App\Services\ForumProcess.
 * Reads JSON from the standard input and answers with a line that starts with @@RESULT@@.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

error_reporting(E_ALL);
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Moscow');

$finished = false;
/** The only way out: throws away what the forum has printed and writes the answer. Null: the account is deleted. */
function finish(?string $error): never
{
    global $finished;
    $finished = true;
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    echo "\n@@RESULT@@", json_encode(['error' => $error], JSON_INVALID_UTF8_SUBSTITUTE);
    exit($error === null ? 0 : 1);
}
// The forum may stop the script by itself: an unfinished transaction is cancelled by the database
register_shutdown_function(function (): void {
    global $finished;
    if (! $finished) {
        $error = error_get_last();
        finish('the forum has stopped the script'.($error ? ': '.$error['message'].' in '.$error['file'].':'.$error['line'] : ''));
    }
});

$input = json_decode((string) stream_get_contents(STDIN), true);
if (! is_array($input) || ! is_int($input['id'] ?? null) || $input['id'] <= 0 || ! is_file($input['forum'].'conf_global.php')) {
    finish('wrong input');
}

// The forum expects a request from a browser
$_SERVER += ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_HOST' => 'localhost', 'SERVER_NAME' => 'localhost', 'REQUEST_URI' => '/', 'QUERY_STRING' => '', 'REQUEST_METHOD' => 'GET', 'HTTP_USER_AGENT' => 'RakNet panel'];
ob_start();
chdir($input['forum']);
define('FORUM_PATH', $input['forum']);
define('IPS_ENFORCE_ACCESS', true);
require FORUM_PATH.'initdata.php';
require_once IPS_ROOT_PATH.'sources/base/ipsRegistry.php';
$registry = ipsRegistry::instance();
$registry->init();
// The deletion of messages and friends needs these classes
require_once IPS_ROOT_PATH.'sources/base/ipsController.php';
require_once IPS_ROOT_PATH.'sources/base/ipsMember.php';
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Moscow');

$forum = ipsRegistry::DB();
// By default the forum shows its own page and stops the script on an error of the database
$forum->return_die = true;
$forum->error = '';

/** The forum keeps the error of the last query and goes on. Here any error has to stop the deletion. */
function check(): void
{
    global $forum;
    if ($forum->error != '') {
        throw new RuntimeException((string) $forum->error);
    }
}

/**
 * A query with the check of the error. The rows are returned only if $read is true.
 *
 * @return array<int, array<string, mixed>>
 */
function run(string $query, bool $read = false): array
{
    global $forum;
    $forum->query($query);
    check();
    $rows = [];
    while ($read && $row = $forum->fetch()) {
        $rows[] = $row;
    }

    return $rows;
}

/** The same values as in the game: OnHouseOwnerChecked, BusinessRelease, GasStationRelease */
function releaseProperty(int $id): void
{
    global $forum;
    $forum->update('house', ['Owned' => -1, 'hCash' => 100], "Owned={$id}");
    $forum->update('bizzes', ['Owned' => -1, 'Locked' => 0, 'Cash' => 0, 'Products' => 10, 'MaxProducts' => 100, 'Weed' => 100, 'MaxProducts2' => 1000], "Owned={$id}");
    $station = ['Owned' => -1, 'Cash' => 0, 'Cenapokupki' => 0];
    for ($i = 1; $i <= 6; $i++) {
        $station["Colonca{$i}"] = 1244;
    }
    $forum->update('bizzes_zapravki', $station, "Owned={$id}");
}

/** Lots of the player disappear with their vehicles, the last bidders get their money back through `cash_back` */
function closeAuction(int $id): void
{
    global $forum;
    foreach (run("SELECT `ID`, `auc_member_id`, `auc_price` FROM `veh_auction` WHERE `Owned` = {$id} FOR UPDATE", true) as $lot) {
        $forum->delete('veh_auction', 'ID='.(int) $lot['ID']);
        if ($lot['auc_member_id'] != 0) {
            $forum->insert('cash_back', ['c_member_id' => (int) $lot['auc_member_id'], 'c_cash' => (int) $lot['auc_price']]);
        }
    }
    // The bids of the player: the lot starts again, the previous bid was given back when it was beaten
    $forum->update('veh_auction', ['auc_member_id' => 0, 'auc_price' => 0], "auc_member_id={$id}");
}

$id = $input['id'];
try {
    // The site and the forum have to work with the same database, otherwise the wrong account would be deleted
    $server = run('SELECT CONCAT(@@hostname, ":", @@port, "/", DATABASE()) AS `server`', true);
    if (($server[0]['server'] ?? '') !== $input['server']) {
        throw new RuntimeException('the forum works with another database');
    }

    run('START TRANSACTION');
    // The game sets the mark at the entrance: from here the player cannot get into the game unnoticed
    $member = run("SELECT `Online`, `Admin` FROM `members` WHERE `member_id` = {$id} FOR UPDATE", true);
    if (! $member || $member[0]['Online'] != 0) {
        throw new RuntimeException('the player is in the game');
    }
    if ($member[0]['Admin'] >= $input['admin_level']) {
        throw new RuntimeException('the level of the player is not lower');
    }
    releaseProperty($id);
    closeAuction($id);
    $forum->delete('vehicles_player', "Owned={$id}");
    $forum->delete('cash_back', "c_member_id={$id}");
    // A code given to a friend belongs to the friend
    $forum->delete('dcode', "(member={$id} AND give=0) OR (to_id={$id} AND give=1)");
    $forum->delete('confirm_link', "c_id={$id}");
    $forum->delete('site_emails', "member_id={$id}");
    $forum->delete('likes', "member_id={$id} OR pp_member_id={$id}");
    check();
    // The forum compares the rights with its current member, here it is a guest. True: accounts with the panel of the forum are refused.
    if (! IPSMember::remove($id, ! $input['forum_panel'])) {
        throw new RuntimeException('the forum has refused to delete the member');
    }
    check();
    run('COMMIT');
} catch (Throwable $error) {
    $forum->error = '';
    $forum->query('ROLLBACK');
    finish(get_class($error).': '.$error->getMessage());
}
finish(null);
