<?php

namespace App\Database\Service;

use App\Database\Service\Service;
use App\Database\Tables\Categories;
use App\Database\Tables\Events;
use App\Database\Tables\Families;
use App\Database\Tables\Items;
use App\Database\Tables\Users;


final readonly class MiddlewareDatabaseService extends Service
{
    use Categories, Events, Families, Items, Users;

    public function isAuthenticated (?int $id): bool {
        $user = $this->findUserById($id);
        return ($user->user_id && $user->approved);
    }

    public function isAdmin(?int $id): bool {
        $user = $this->findUserById($id);
        return ($user->user_id && $user->admin);
    }

    public function isShopper(int $id, int $shopUserId): bool {
        $query = $this->db
                      ->selectQuery()
                      ->select(["count" => "count(*)"])
                      ->from(["s" => "shoppers"])
                      ->where([
                          "s.user_id" => $id,
                          "s.shop_user_id" => $shopUserId,
                      ]);
        return $this->db->execute($query)->fetch(\PDO::FETCH_ASSOC)["count"] === 1;
    }

    public function isItemOwner(int $loggedUserId, int $shopUserid, int $itemId): bool {
        $query = $this->db
                      ->selectQuery()
                      ->select(["count" => "count(*)"])
                      ->from(["i" => "items"])
                      ->where([
                          "i.item_id" => $itemId,
                          "i.user_id" => $shopUserid,
                          "i.create_user_id" => $loggedUserId,
                      ]);
        return $this->db->execute($query)->fetch(\PDO::FETCH_ASSOC)["count"] === 1;
    }
}
