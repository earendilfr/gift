<?php

namespace App\Database\Service;

use App\Database\Entity\Item;
use App\Database\Entity\User;
use App\Database\Tables\Items;
use App\Database\Tables\Shoppers;
use App\Database\Tables\Users;

final readonly class HomeDatabaseService extends Service
{
    use Users, Items;

    public function findUsersShopFor(int $id): array {
        $query = $this->db->selectQuery();
        $query->select([
                  "u.user_id",
                  "u.fullname",
                  "last_updated" => $query->func()->max("i.last_modified"),
              ])
              ->from(["u" => "users"])
              ->join([
                  "s" => [
                      "table" => "shoppers",
                      "type" => "inner",
                      "conditions" => "s.shop_user_id = u.user_id",
                  ],
                  "i" => [
                      "table" => "items",
                      "type" => "left outer",
                      "conditions" => "i.user_id = u.user_id",
                  ]
              ])
              ->where(["s.user_id" => $id])
              ->groupBy([
                  "u.user_id",
                  "u.fullname",
              ])
              ->orderBy("u.fullname");
              return hydrate(
                  $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC) ?: [],
                  User::class,
              );
    }

    public function findUsersNotShopFor(int $id): array {
        $query = $this->db
                      ->selectQuery()
                      ->select([
                          "u.user_id",
                          "u.fullname",
                      ])
                      ->from(["m" => "memberships"])
                      ->join([
                          "o" => [
                              "table" => "memberships",
                              "type" => "inner",
                              "conditions" => [
                                  "m.family_id = o.family_id",
                                  "o.user_id IS NOT" => $id,
                              ],
                          ],
                          "u" => [
                              "table" => "users",
                              "type" => "inner",
                              "conditions" => "o.user_id = u.user_id",
                          ],
                          "s" => [
                              "table" => "shoppers",
                              "type" => "left outer",
                              "conditions" => [
                                  "o.user_id = s.shop_user_id",
                                  "s.shop_user_id" => $id,
                              ],
                          ],
                      ])
                      ->where([
                          "m.user_id" => $id,
                          "OR" => [
                              ["s.pending IS" => null],
                              ["s.pending" => true],
                          ],
                      ])
                      ->orderBy("u.fullname");
        return hydrate(
            $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC) ?: [],
            User::class,
        );
    }

    public function RegisterShopFor(User $loggedUser, User $shopUser): bool {
        $query = $this->db
                      ->insertQuery()
                      ->insert(["user_id", "shop_user_id"])
                      ->values([
                          "user_id" => $loggedUser->user_id,
                          "shop_user_id" => $shopUser->user_id,
                      ])
                      ->into("shoppers");
        if ($count = $this->db->execute($query)->rowCount() !== 1) {
            throw new GenericException(
                __("Unable to register for shopping for user %u. Check with your admin.", $loggedUser-->username),
            );
        }
        return $count === 1;
    }

    public function UnregisterShopFor(User $loggedUser, User $shopUser): bool {
        $query = $this->db
                      ->deleteQuery()
                      ->delete("shoppers")
                      ->where([
                          "user_id" => $loggedUser->user_id,
                          "shop_user_id" => $shopUser->user_id,
                      ]);
        if ($count = $this->db->execute($query)->rowCount() !== 1) {
            throw new GenericException(
                __("Unable to unregister for shopping for user %u. Check with your admin.", $loggedUser-->username),
            );
        }
        return $count === 1;
    }
}
