<?php

#
# Translate a message string using gettext with optional placeholder replacement.
#
# This function serves as a wrapper around gettext() for localization (i18n).
# It supports sprintf-style placeholders for dynamic content insertion.
#
# @param string|null $message The message to be translated. May contain sprintf placeholders
#           (e.g., %s for strings, %d for integers). Null returns empty string.
#
# @param mixed ...$context Optional values to replace placeholders in the translated string.
#           Values are passed to vsprintf() in the order provided.
#
# @return string The translated string with placeholders replaced, or empty string if the message is null
#
function __(?string $message, ...$context): string {
    if ($message === null) {
        return "";
    }
    $translatedMessage = gettext($message);

    if (!empty($context)) {
        $translatedMessage = vsprintf($translatedMessage, $context);
    }
    return $translatedMessage;
}

#
# array_map recursively on array
#
# @param $callable callable function
# @param $array array to map
# @param $array array to map
#
# @return array
#
function array_map_recursive(
    ?callable $callback,
    array $array,
    array ...$arrays,
): array {
    $func = function ($item) use (&$func, &$callback) {
        return is_array($item) ? array_map_recursive($func, $item) : call_user_func($callback, $item);
    };
    return array_map($func, $array);
}

#
# call a array_map callback recursively on array
# 
# @param $callable callable function
# @param $array array to map
# @param $array array to map
#
# @return array
#
function trim_recursive(mixed $value) {
    if (is_array($value)) {
        return array_map("trim_recursive", $value);
    }
    return trim($value);
}

#
# Indique is a value is not null
#
# @param mixed $value The value to check
#
# @return bool
#
function is_not_null(mixed $value) {
    return !is_null($value);
}

#
# Transform a boolean value to a string 'true' or 'false'
#
# @param bool $bool The boolean value to transform
#
# @return string 'true' or 'false'
#
function btos(bool $bool): string {
    return (bool)$bool ? "true" : "false";
}

#
# Generate a password with hex-decimal characters with a size indicated in argument
# The minimum size is 16 characters
#
# @param int $size Size of the password. By default, 16.
#
# @return string A password with hexa-decimal characters only
#
function generatePassword(int $size = 16): string {
    if ($size < 16) {
        $size = 16;
    }
    return bin2hex(random_bytes($size / 2));
}

#
# Hydrate an array of array to an array of class
#
# @param array $rows Array of array to hydrate (mainly return from DB request)
# @param string $class Name of the class to hydrate
#
# @return array Array of class
#
function hydrate (
    array $rows,
    string $class,
) {
    $results = [];
    foreach($rows as $row) {
        $results[] = new $class($row);
    }
    return $results;
}
