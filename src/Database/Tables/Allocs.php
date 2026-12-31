<?php

namespace App\Database\Tables;

use App\Database\Entity\User;
use App\Database\Entity\Item;
use App\Module\Exception\GenericException;

trait Allocs
{
    public function reserveItem(
        User $user,
        Item $item,
    ) {
        $query = $this->db
                      ->selectQuery()
                      ->select(["a.user_id", "a.item_id"])
                      ->from(["a" => "allocs"])
                      ->where([
                          "a.user_id" => $user->user_id,
                          "a.item_id" => $item->item_id,
                      ]);
        if ($this->db->execute($query)->rowCount() === 1) {
            throw new GenericException(__("Item %s was already reserved by user %s", $item->description,$user->username));
        }
        $query = $this->db
                      ->insertQuery()
                      ->insert(["user_id", "item_id", "bought"])
                      ->into("allocs")
                      ->values([
                          "user_id" => $user->user_id,
                          "item_id" => $item->item_id,
                          "bought" => btos(false),
                      ]);
        return $this->db->execute($query)->rowCount() === 1;
    }

    public function releaseItem(
        User $user,
        Item $item,
    ) {
        $query = $this->db
                      ->selectQuery()
                      ->select(["a.user_id", "a.item_id"])
                      ->from(["a" => "allocs"])
                      ->where([
                          "a.user_id" => $user->user_id,
                          "a.item_id" => $item->item_id,
                      ]);
        if ($this->db->execute($query)->rowCount() !== 1) {
            throw new GenericException(__("Item %s is not reserved by user %s",$item->description,$user->username));
        }
        $query = $this->db
                      ->deleteQuery()
                      ->delete("allocs")
                      ->where([
                          "user_id" => $user->user_id,
                          "item_id" => $item->item_id,
                      ]);
        return $this->db->execute($query)->rowCount() === 1;
    }

    public function purchaseItem(
        User $user,
        Item $item,
    ) {
        $query = $this->db
                      ->selectQuery()
                      ->select(["a.user_id", "a.item_id"])
                      ->from(["a" => "allocs"])
                      ->where([
                          "a.user_id" => $user->user_id,
                          "a.item_id" => $item->item_id,
                      ]);
        if ($this->db->execute($query)->rowCount() === 1) {
            $query = $this->db
                          ->updateQuery()
                          ->update("allocs")
                          ->set([
                              "bought" => btos(true),
                          ])
                          ->where([
                              "user_id" => $user->user_id,
                              "item_id" => $item->item_id,
                          ]);
            return $this->db->execute($query)->rowCount() === 1;
        }
        $query = $this->db
                      ->insertQuery()
                      ->insert(["user_id", "item_id", "bought"])
                      ->into("allocs")
                      ->values([
                          "user_id" => $user->user_id,
                          "item_id" => $item->item_id,
                          "bought" => btos(true),
                      ]);
        return $this->db->execute($query)->rowCount() === 1;
    }

    public function returnItem(
        User $user,
        Item $item,
    ) {
        $query = $this->db
                      ->selectQuery()
                      ->select(["a.user_id", "a.item_id"])
                      ->from(["a" => "allocs"])
                      ->where([
                          "a.user_id" => $user->user_id,
                          "a.item_id" => $item->item_id,
                      ]);
        if ($this->db->execute($query)->rowCount() !== 1) {
            throw new GenericException(__("Item %s is not reserved by user %s",$item->description,$user->username));
        }
        $query = $this->db
                      ->updateQuery()
                      ->update("allocs")
                      ->set([
                          "bought" => btos(false),
                      ])
                      ->where([
                          "a.user_id" => $user->user_id,
                          "a.item_id" => $item->item_id,
                      ]);
        return $this->db->execute($query)->rowCount() === 1;
    }
}
