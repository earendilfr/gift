<?php

namespace App\Application\Admin\Families;

use Cake\Validation\Validator;

use App\Database\Entity\Family;
use App\Database\Service\AdminFamiliesDatabaseService;
use App\Module\Exception\ValidationException;

final readonly class FamilyValidation
{
    public function __construct (
        private AdminFamiliesDatabaseService $db,
    ) {
    }

    public function validateFamilyForm(array $familySubmitedValues): void {
        $validator = new Validator();
        $validator->requirePresence("familyname", true, __("Field is required"))
                  ->notEmptyString("familyname", __("Family name is required"))
                  ->maxLength("familyname", 50, __("Maximum length is %d", 50))
                  ->add("familyname", "familynameIsUnique", [
                      "rule" => function ($value, $context): bool {
                          $family = $this->db->findFamilyByName($value);
                          return !($family->family_id &&
                              (int)$family->family_id !== (int)$context["data"]["family_id"]);
                      },
                      "message" => __("Family Name already exist"),
                  ]);
        $errors = $validator->validate($familySubmitedValues);
        if ($errors) {
            throw new ValidationException($errors);
        }
    }
}
