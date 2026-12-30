<?php

namespace App\Database\Tables;

use App\Database\Entity\Item;
use App\Module\Exception\GenericException;

trait Items
{
    public function findItemsByUser(int $userId): array {
        $query = $this->db
                      ->selectQuery();
        $query->select([
                  "i.item_id",
                  "i.user_id",
                  "i.create_user_id",
                  "i.category_id",
                  "i.description",
                  "i.price",
                  "i.store",
                  "i.url",
                  "i.comment",
                  "i.image_filename",
                  "i.last_modified",
                  "category" => "c.categoryname",
                  "create_user" => $query->func()->coalesce([
                      $query->func()->nullif([
                          "cu.fullname" => "identifier",
                          "''" => "literal",
                      ]),
                      "cu.username" => "identifier",
                  ]),
                  "reserved_user_id" => "a.user_id",
                  "bought" => $query->func()->coalesce([
                      "a.bought" => "identifier",
                      "FALSE" => "literal",
                  ]),
              ])
              ->from(["i" => "items"])
              ->join([
                  "c" => [
                      "table" => "categories",
                      "type" => "inner",
                      "conditions" => "c.category_id = i.category_id",
                  ],
                  "cu" => [
                      "table" => "users",
                      "type" => "inner",
                      "conditions" => "cu.user_id = i.create_user_id",
                  ],
                  "a" => [
                      "table" => "allocs",
                      "type" => "left",
                      "conditions" => "a.item_id = i.item_id",
                  ],
              ])
              ->where([
                  "i.user_id" => $userId,
              ])
              ->orderBy("i.description");
        return $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    public function findItemById(string $id): Item {
        $query = $this->db
                      ->selectQuery()
                      ->select([
                          "i.item_id",
                          "i.user_id",
                          "i.create_user_id",
                          "i.category_id",
                          "i.description",
                          "i.price",
                          "i.store",
                          "i.url",
                          "i.comment",
                          "i.image_filename",
                          "i.last_modified",
                          "category" => "c.categoryname",
                      ])
                      ->from(["i" => "items"])
                      ->join([
                          "c" => [
                              "table" => "categories",
                              "type" => "inner",
                              "conditions" => "c.category_id = i.category_id",
                          ],
                      ])
                      ->where(["i.item_id" => $id]);
        return new Item($this->db->execute($query)->fetch(\PDO::FETCH_ASSOC) ?: []);
    }

    public function createItem(Item $item) {
        $itemDb = $item->toDb();
        $query = $this->db
                      ->insertQuery()
                      ->insert(array_keys($itemDb))
                      ->values($itemDb)
                      ->into("items");
        return $this->db->execute($query);
    }

    public function updateItem(Item $item): bool {
        $query = $this->db
                      ->updateQuery()
                      ->update("items")
                      ->set($item->toDb())
                      ->where([
                          "item_id" => $item->item_id,
                      ]);
        $count = $this->db->execute($query)->rowCount();
        return $count > 0;
    }

    public function deleteItem(Item $item): bool {
        $query = $this->db
                      ->deleteQuery()
                      ->delete("items")
                      ->where(["item_id" => $item->item_id]);
        $count = $this->db->execute($query)->rowCount();
        return $count > 0;
    }
}
