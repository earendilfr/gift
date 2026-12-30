<?php

namespace App\Database\Service;

use App\Module\Database\QueryFactory;

abstract readonly class Service
{
    public function __construct (
        protected readonly QueryFactory $db,
    ) {
    }
}
