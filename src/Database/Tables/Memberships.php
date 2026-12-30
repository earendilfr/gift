<?php

namespace App\Database\Tables;

use App\Database\Entity\User;
use App\Database\Entity\Family;
use App\Module\Exception\GenericException;

trait Memberships
{
    public function addUserInFamilies (
        User $user,
        array $families,
        bool $approved = false,
    ): bool {
        $query = $this->db
                      ->insertQuery()
                      ->insert(["user_id", "family_id", "approved"])
                      ->into("memberships");
        foreach($families as $family) {
            if (is_a($family, Family::class)) {
                $query->values([
                    "user_id" => $user->user_id,
                    "family_id" => $family->family_id,
                    "approved" => btos($approved),
                ]);
            }
        }
        return $this->db->execute($query)->rowCount() > 0;
    }

    public function addUsersInFamily(
        array $users,
        Family $family,
        bool $approved = false,
    ): bool {
        $query = $this->db
                      ->insertQuery()
                      ->insert(["user_id", "family_id", "approved"])
                      ->into("memberships");
        foreach($users as $user) {
            $query->values([
                "user_id" => $user->user_id,
                "family_id" => $family->family_id,
                "approved" => btos($approved),
            ]);
        }
        return $this->db->execute($query)->rowCount() > 0;
    }
}
