<?php

namespace App\Application\Admin\Categories;

use Cake\Validation\Validator;

use App\Database\Entity\Category;
use App\Database\Service\AdminCategoriesDatabaseService;
use App\Module\Exception\ValidationException;

final readonly class CategoryValidation
{
    public function __construct (
        private AdminCategoriesDatabaseService $db,
    ) {
    }

    public function validateCategoryForm (array $categorySubmitedValues): void {
        $validator = new Validator();
        $validator->requirePresence("categoryname", true, __("Field is required"))
                  ->notEmptyString("categoryname", __("Category name is required"))
                  ->maxLength("categoryname", 50, __("Maximum length is %d", 50))
                  ->add("categoryname", "categorynameIsUnique", [
                      "rule" => function ($value, $context): bool {
                          $category = $this->db->findCategoryByName($value);
                          return !($category->category_id &&
                              (int)$category->category_id !== (int)$context["data"]["category_id"]);
                      },
                      "message" => __("Category name already exist"),
                  ]);
        $errors = $validator->validate($categorySubmitedValues);
        if ($errors) {
            throw new ValidationException($errors);
        }
    }
}
