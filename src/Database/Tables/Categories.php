<?php

namespace App\Database\Tables;

use Cake\Database\Query;

use App\Database\Entity\Category;

trait Categories
{
    public function findAllCategories(): array {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("categories")
                      ->orderByAsc("categoryname");
        return hydrate(
            $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC) ?: [],
            Category::class,
        );
    }

    public function findCategoryById(int $id): Category {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("categories")
                      ->where(["category_id" => $id]);
        return new Category($this->db->execute($query)->fetch(\PDO::FETCH_ASSOC) ?: []);
    }

    public function findCategoryByName(string $categoryname): Category {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("categories")
                      ->where(["categoryname" => $categoryname]);
        return new Category($this->db->execute($query)->fetch(\PDO::FETCH_ASSOC) ?: []);
    }

    public function createCategory(Category $category): int {
        $categoryDb = $category->toDb();
        $query = $this->db
                      ->insertQuery()
                      ->insert(array_keys($categoryDb))
                      ->into("categories")
                      ->values($categoryDb);
        if (!$category_id = $this->db->execute($query)->lastInsertId()) {
            throw new GenericException(
                __("Unable to create category %s. Check with your admin.", $category->categoryname),
            );
        }
        return $category_id;
    }

    public function deleteCategory(Category $category): bool {
        $query = $this->db
                      ->deleteQuery()
                      ->delete("categories")
                      ->where(["category_id" => $category->category_id]);
        if (!$count = $this->db->execute($query)->rowCount()) {
            throw new GenericException(
                __("Unable to delete category %s. Check with your admin.", $category->categoryname),
            );
        }
        return $count > 0;
    }

    public function updateCategory(Category $category): bool {
        $query = $this->db
                      ->updateQuery()
                      ->update("categories")
                      ->set($category->toDb())
                      ->where(["category_id" => $category->category_id]);
        if (!$count = $this->db->execute($query)->rowCount()) {
            throw new GenericException(
                __("Unable to update category %s. Check with your admin.", $category->categoryname),
            );
        }
        return $count > 0;
    }
}
