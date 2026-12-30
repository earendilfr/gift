<?php

namespace App\Database\Service;

use App\Database\Entity\Category;
use App\Database\Tables\Categories;
use App\Module\Exception\GenericException;

final readonly class AdminCategoriesDatabaseService extends Service
{
    use Categories;

    public function findAllCategoriesWithItems(): array {
        $query = $this->db
                      ->selectQuery();
        $query->select([
                "c.category_id",
                "c.categoryname",
                "items" => $query->func()->count("i.*"),
              ])
              ->from(["c" => "categories"])
              ->join([
                  "i" => [
                      "table" => "items",
                      "type" => "left",
                      "conditions" => "i.category_id = c.category_id",
                  ],
              ])
              ->groupBy("c.category_id")
              ->orderBy("c.categoryname");
        return $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }
}
