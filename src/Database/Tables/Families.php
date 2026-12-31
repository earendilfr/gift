<?php

namespace App\Database\Tables;

use Cake\Database\Query;

use App\Database\Entity\Family;

trait Families
{
    public function findAllFamilies(): array {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("families")
                      ->orderByAsc("familyname");
        return hydrate(
            $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC) ?: [],
            Family::class,
        );
    }

    public function findFamilyById(int $id): Family {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("families")
                      ->where(["family_id" => $id]);
        return new Family($this->db->execute($query)->fetch(\PDO::FETCH_ASSOC) ?: []);
    }

    public function findFamilyByName(string $familyname): Family {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("families")
                      ->where(["familyname" => $familyname]);
        return new Family($this->db->execute($query)->fetch(\PDO::FETCH_ASSOC) ?: []);
    }

    public function createFamily(Family $family): int {
        $familyDb = $family->toDb();
        $query = $this->db
                      ->insertQuery()
                      ->insert(array_keys($familyDb))
                      ->into("families")
                      ->values($familyDb);
        $familyId = $this->db->execute($query)->lastInsertId();
        if (!$familyId) {
            throw new GenericException(__(
                "Unable to create family %s. Check with your admin.",
                $family->familyname,
            ));
        }
        return $familyId;
    }

    public function updateFamily(Family $family): bool {
        $query = $this->db
                      ->updateQuery()
                      ->update("families")
                      ->set($family->toDb())
                      ->where(["family_id" => $family->family_id]);
        if ($this->db->execute($query)->rowCount() < 1) {
            throw new GenericException(__(
                "Unable to update family %s. Check with your admin.",
                $family->familyname,
            ));
        }
        return true;
    }

    public function deleteFamily(Family $family): bool {
        $query = $this->db
                      ->deleteQuery()
                      ->delete("families")
                      ->where(["family_id" => $family->family_id]);
        if ($this->db->execute($query)->rowCount() < 1) {
            throw new GenericException(__(
                "Unable to delete family %s. Check with your admin.",
                $family->familyname,
            ));
        }
        return true;
    }
}
