<?php

namespace App\Module\Exception;

final class GenericException extends \RuntimeException
{
    public readonly string $context;

    public function __construct (string $message, string $context = "") {
        parent::__construct($message);
        $this->context = $context;
    }
}
