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
        if (!$family_id = $this->db->execute($query)->lastInsertId()) {
            throw new GenericException(
                __("Unable to create family %s. Check with your admin.", $family->familyname),
            );
        }
        return $family_id;
    }

    public function updateFamily(Family $family): bool {
        $query = $this->db
                      ->updateQuery()
                      ->update("families")
                      ->set($family->toDb())
                      ->where(["family_id" => $family->family_id]);
        if (!$count = $this->db->execute($query)->rowCount()) {
            throw new GenericException(
                __("Unable to update family %s. Check with your admin.", $family->familyname),
            );
        }
        return $count > 0;
    }

    public function deleteFamily(Family $family): bool {
        $query = $this->db
                      ->deleteQuery()
                      ->delete("families")
                      ->where(["family_id" => $family->family_id]);
        if (!$count = $this->db->execute($query)->rowCount()) {
            throw new GenericException(
                __("Unable to delete family %s. Check with your admin.", $family->familyname)
            );
        }
        return $count > 0;
    }
}
