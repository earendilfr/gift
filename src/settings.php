<?php

# Load default settings

require_once(ROOT_DIR . "/src/defaults.php");

if (file_exists(ROOT_DIR . "/config/env.php")) {
    require_once(ROOT_DIR . "/config/env.php");
}

$_ENV["APP_ENV"] = strtolower($_ENV["APP_ENV"] ?? $_SERVER["APP_ENV"] ?? "dev");

if (file_exists($appConfigFile = ROOT_DIR . "/config/config.{$_ENV["APP_ENV"]}.php")) {
    require_once($appConfigFile);
} elseif (file_exists($appConfigFile = ROOT_DIR . "/config/config.php")) {
    require_once($appConfigFile);
}

return array_replace_recursive($defaultSettings, $settings);
