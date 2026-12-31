<?php

namespace App\Database\Service;

use App\Database\Entity\Family;
use App\Database\Service\Service;
use App\Database\Tables\Users;
use App\Database\Tables\Families;
use App\Database\Tables\Memberships;

final readonly class RegisterDatabaseService extends Service
{
    use Users, Families, Memberships;

    public function findFamiliesByIds(array $familiesId): array {
        $query = $this->db
                      ->selectQuery()
                      ->select(["f.family_id", "f.familyname"])
                      ->from(["f" => "families"])
                      ->whereInList("f.family_id", array_filter($familiesId, "is_numeric"));
        return hydrate(
            $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC),
            Family::class,
        );
    }

    public function createUser(User $user): int {
        $userDb = $user->toDb();
        $query = $this->db
                      ->insertQuery()
                      ->insert(array_keys($userDb))
                      ->values($userDb)
                      ->into("users");
        $userId = $this->db->execute($query)->lastInsertId();
        if (!$userId) {
            throw new GenericException(
                __("Unable to create user %s. Check with your admin.", $user->username),
            );
        }
        return $userId;
    }
}
