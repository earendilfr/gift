<?php

namespace App\Database\Tables;

use App\Database\Entity\User;
use App\Module\Exception\GenericException;

trait Shoppers
{
    public function registerShopUser (
        User $user,
        array $shopUsers,
    ): bool {
        $query = $this->db
                      ->insertQuery()
                      ->insert(["user_id", "shop_user_id"])
                      ->into("shoppers");
        foreach ($shopUsers as $shopUser) {
            if (is_a($shopUser, User::class)) {
                $query->values([
                    "user_id" => $user->user_id,
                    "shop_user_id" => $shopUser->user_id,
                ]);
            }
        }

        return $this->db->execute($query)->rowCount() === count($shopUsers);
    }

    public function unregisterShopUser (
        User $user,
        User $shopUser,
    ): bool {
        $query = $this->db
                      ->deleteQuery()
                      ->delete("shoppers")
                      ->where([
                          "user_id" => $user->user_id,
                          "shop_user_id" => $shopUser->user_id,
                      ]);

        return $this->db->execute($query)->rowCount() === 1;
    }
}
