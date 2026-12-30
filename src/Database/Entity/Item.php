<?php

namespace App\Database\Entity;

use App\Database\Entity\Entity;

class Item extends Entity
{
    public ?string $item_id;
    public ?int $user_id;
    public ?int $create_user_id;
    public ?int $category_id;
    public ?string $description;
    public ?float $price;
    public ?string $store;
    public ?string $url;
    public ?string $comment;
    public ?string $image_filename;
    public ?string $last_modified {
        get { return $this->last_modified; }
        set (?string $last_modified) {
            if ($last_modified = \DateTime::createFromFormat('Y-m-d H:i:s.u', $last_modified)) {
                $this->last_modified = $last_modified->format('Y-m-d H:i:s.u');
            }
        }
    }
    public ?bool $visible_owner {
        get { return $this->create_user_id === $this->user_id; }
    }

    public function __construct (array $itemData = []) {
        $this->item_id = $itemData["item_id"] ?? null;
        $this->user_id = $itemData["user_id"] ?? null;
        $this->create_user_id = $itemData["create_user_id"] ?? null;
        $this->category_id = $itemData["category_id"] ?? null;
        $this->description = $itemData["description"] ?? null;
        $this->price = $itemData["price"] ?? null;
        $this->store = $itemData["store"] ?? null;
        $this->url = $itemData["url"] ?? null;
        $this->comment = $itemData["comment"] ?? null;
        $this->image_filename = $itemData["image_filename"] ?? null;
        $this->last_modified = $itemData["last_modified"] ?? null;
    }
}
