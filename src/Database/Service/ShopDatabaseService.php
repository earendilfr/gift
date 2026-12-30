<?php

namespace App\Database\Service;

use App\Database\Entity\User;
use App\Database\Tables\Categories;
use App\Database\Tables\Items;
use App\Database\Tables\Users;
use App\Database\Tables\Allocs;

final readonly class ShopDatabaseService extends Service
{
    Use Allocs, Categories, Items, Users;
}
