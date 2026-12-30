<?php

namespace App\Database\Service;

use App\Database\Entity\User;
use App\Database\Service\Service;;
use App\Database\Tables\Users;

final readonly class AdminUsersDatabaseService extends Service
{
    use Users;
}
