<?php

use Cake\Database\Connection;
use Cake\Database\Driver\Postgres;

# Default configuration values.
$defaultSettings = [
    "root_dir" => ROOT_DIR,
    # Database settings
    "db" => [
        "className" => Connection::class,
        "driver" => Postgres::class,
        "host" => "localhost",
        "database" => "giftdb",
        "username" => "gift",
        "password" => "changeme",
        "encoding" => "utf8",
        "quoteIdentifiers" => true,
        "log" => false,
        "persistent" => false,
        "flags" => [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_EMULATE_PREPARES => true,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        ],
    ],
    # Template renderer settings
    "renderer" => [
        "path" => ROOT_DIR . "/templates",
        #"cache" => ROOT_DIR . "/templates_c",
    ],
    # Session
    "session" => [
        "name" => "gift",
        "lifetime" => 7200,
        "cookie_secure" => true,
        "use_strict_mode" => true,
        "cookie_httponly" => true,
    ],
    # Logger config
    "logger" => [
        # "mode" => "syslog"
        "mode" => "error",
        "level" => Monolog\Level::Debug,
    ],
    # Mailer (SMTP)
    "smtp" => [
        # Mailer info
        "type" => "smtp",
        "host" => "localhost",
        "port" => 25,
        # If required, you can put the username and password
        #"username" => "my-user",
        #"password" => "my-pass"
        
        # The email source (From: header)
        "from" => "noreply@example.com",

        # The email reply address (Reply-to: header)
        "reply_to" => "contact@example.com"
    ],
    # App settings
    "app" => [
        # The maximum number of days before an event which produces a notification.
        "event_threshold" => 60,

        # Whether or not requesting to shop for someone is immediately approved.
        "shop_requires_approval" => false,

        # Whether or not requesting a new account is immediately approved.
        "newuser_requires_approval" => true,

        # Whether or not whom an item is reserved/bought by is hidden.
        "anonymous_purchasing" => true,

        # The number of your items that show on each page.
        "items_per_page" => 10,

        # Whether or not to show brief blurbs in certain spots which describe how
        # features work.
        "show_helptext" => false,

        # Whether or not clicking the Delete Item link requires a JavaScript-based
        # confirmation.
        "confirm_item_deletes" => false,

        # Whether or not to allow multiple quantities of an item.
        "allow_multiples" => false,

        # This is prefixed to all currency values, set it as appropriate for your currency.
        "currency_symbol" => "&euro;",

        # Whether or not your own events show up on the home page.
        "show_own_events" => true,

        # The length of random generated passwords.
        "password_length" => 32,

        # Need change password after reset
        "password_need_change" => true,

        # Whether or not to hide the price when it's $0.00.
        "hide_zero_price" => true,

        # The *sub*-directory we we can store item images.
        # If you don't want to enable this, put this variable at false or let it empty
        # If the directory doesn't exist, will not work
        "image_subdir" => "item_images",
    ],
];
