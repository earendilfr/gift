<?php

namespace App\Application\Shop;

use Cake\Validation\Validator;

use App\Database\Entity\Item;
use App\Database\Service\ShopDatabaseService;
use App\Module\Exception\ValidationException;

final readonly class ItemValidation
{
    public function __construct (
        private readonly ShopDatabaseService $db,
    ) {
    }

    public function validateItemForm(array $itemSubmitedValues): void {
        $validator = new Validator();
        $validator->requirePresence("description", true, __("Field is required"))
                  ->notEmptyString("description", __("Description is required"))
                  ->maxLength("description", 255, __("Maximum length is %d", 255))
                  ->greaterThanOrEqual(
                      "price",
                      0,
                      __("Price should be positive"), function (array $context): bool {
                          return is_null($context["data"]["price"]);
                      },
                  )
                  ->url("url", __("URL is not valid"), function (array $context):bool {
                      return is_null($context["data"]["url"]);
                  })
                  ->maxLength("url", 255, __("Maximum length is %d", 255));

        $errors = $validator->validate($itemSubmitedValues);
        if ($errors) {
            throw new ValidationException($errors);
        }
    }
}
