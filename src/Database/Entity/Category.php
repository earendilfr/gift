<?php

namespace App\Database\Entity;

use App\Database\Entity\Entity;

class Category extends Entity
{
    public ?int $category_id;
    public ?string $categoryname;

    public function __construct (array $categoryData = []) {
        $this->category_id = $categoryData["category_id"] ?? null;
        $this->categoryname = $categoryData["categoryname"] ?? null;
    }
}
