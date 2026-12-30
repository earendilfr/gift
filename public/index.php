<?php

/*
 * Bootstrap the application
 */

if (!defined("ROOT_DIR")) {
    define("ROOT_DIR", dirname(__DIR__, 1));
}

$app = require ROOT_DIR . "/src/bootstrap.php";
$app->run();
