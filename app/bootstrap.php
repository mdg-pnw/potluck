<?php
declare(strict_types=1);

define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));

$GLOBALS['CONFIG'] = require (is_file(APP_DIR . '/config.php') ? APP_DIR . '/config.php' : APP_DIR . '/config.sample.php');

require APP_DIR . '/helpers.php';
require APP_DIR . '/Store.php';
require APP_DIR . '/Mailer.php';

define('DATA_DIR', rtrim((string) cfg('data_dir', ROOT_DIR . '/data'), '/'));
date_default_timezone_set((string) cfg('timezone', 'UTC'));

// First run: create the data folders and lock them away from the web.
foreach (['events', 'trash', 'logs'] as $sub) {
    if (!is_dir(DATA_DIR . "/$sub")) {
        mkdir(DATA_DIR . "/$sub", 0775, true);
    }
}
if (!is_file(DATA_DIR . '/.htaccess')) {
    file_put_contents(DATA_DIR . '/.htaccess', "Require all denied\n");
}

session_name('potluck');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => base_path() . '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => is_https(),
]);
session_start();
