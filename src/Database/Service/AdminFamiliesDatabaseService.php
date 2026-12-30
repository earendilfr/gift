<?php

namespace App\Database\Service;

use App\Database\Entity\Family;
use App\Database\Entity\User;
use App\Database\Tables\Families;
use App\Database\Tables\Memberships;
use App\Database\Tables\Users;
use App\Module\Exception\GenericException;

final readonly class AdminFamiliesDatabaseService extends Service
{
    use Families, Memberships, Users;

    public function findAllFamiliesWithMembers(): array {
        $query = $this->db
                      ->selectQuery();
        $query->select([
                  "f.family_id",
                  "f.familyname",
                  "members" => $query->func()->count("m.*"),
              ])
              ->from(["f" => "families"])
              ->join([
                  "m" => [
                      "table" => "memberships",
                      "type" => "left",
                      "conditions" => "m.family_id = f.family_id",
                  ],
              ])
              ->groupBy("f.family_id")
              ->orderBy("f.familyname");
        return $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    public function findUsersInFamily(Family $family): array {
        $query = $this->db
                      ->selectQuery()
                      ->select([
                          "user_id" => "u.user_id",
                          "username",
                          "fullname",
                          "email",
                          "approved" => "m.approved",
                      ])
                      ->from(["u" => "users"])
                      ->join([
                          "m" => [
                              "table" => "memberships",
                              "type" => "inner",
                              "conditions" => "m.user_id = u.user_id",
                          ],
                      ])
                      ->where(["m.family_id" => $family->family_id])
                      ->orderBy("username");
        return $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    public function findUsersNotInFamily(Family $family): array {
        $query = $this->db
                      ->selectQuery()
                      ->select([
                          "user_id" => "u.user_id",
                          "username" => "u.username",
                          "fullname" => "u.fullname",
                          "email" => "u.email",
                          "approved" => "m.approved",
                      ])
                      ->from(["u" => "users"])
                      ->join([
                          "m" => [
                              "table" => "memberships",
                              "type" => "LEFT",
                              "conditions" => [
                                  "m.user_id = u.user_id",
                                  ""
                              ],
                          ],
                      ])
                      ->where([
                          "OR" => [
                              [ "m.family_id IS NOT" => $family->family_id ],
                              [ "m.family_id IS" => null ],
                          ]
                      ])
                      ->orderBy("username");
        return $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    public function approveUserInFamily(
        User $user,
        Family $family,
    ): bool {
        $query = $this->db
                      ->updateQuery()
                      ->update("memberships")
                      ->set(["approved" => true])
                      ->where([
                          "user_id" => $user->user_id,
                          "family_id" => $family->family_id,
                      ]);
        if (!$count = $this->db->execute($query)->rowCount()) {
            throw new GenericException(
                __(
                    "Unable to approve the user %s in family %s. Check with your admin.",
                    $user->username,
                    $family->familyname,
                )
            );
        }
        return $count > 0;
    }

    public function deleteUserInFamily(
        User $user,
        Family $family,
    ): bool {
        $query = $this->db
                      ->deleteQuery()
                      ->delete("memberships")
                      ->where([
                          "user_id" => $user->user_id,
                          "family_id" => $family->family_id,
                      ]);
        return $this->db->execute($query)->rowCount() > 0;
    }
}
