<?php

namespace App\Application\Authentication;

use Cake\Validation\Validator;

use App\Database\Entity\User;
use App\Database\Service\RegisterDatabaseService;
use App\Module\Exception\ValidationException;

final readonly class RegisterValidation
{
    public function __construct (
        private RegisterDatabaseService $db,
    ) {
    }

    public function validateRegisterForm(array $registerSubmitedValues): void {
        $validator = new Validator();
        $validator->requirePresence("username", true, __("Field is required"))
                  ->notEmptyString("username", __("Username is required"))
                  ->minLength("username", 3, __("Minimum length is %d", 3))
                  ->maxLength("username", 50, __("Maximum length is %d", 50))
                  ->requirePresence("fullname", true, __("Field is required"))
                  ->notEmptyString("fullname", __("Fullname is required"))
                  ->minLength("fullname", 1, __("Minimum length is %d", 1))
                  ->maxLength("fullname", 100, __("Maximum length is %d", 100))
                  ->add("username", "usernameIsUnique", [
                      "rule" => function ($value, $context): bool {
                          $user = $this->db->findUserByName($value);
                          return !(is_a($user, User::class) &&
                              (int)$user->id !== (int)$context["data"]["user_id"]);
                      },
                      "message" => __("Username already exist"),
                  ])
                  ->requirePresence("email", true, __("Field is required"))
                  ->notEmptyString("email", __("Email is required"))
                  ->maxLength("email", 255, __("Maximum length is %d", 255))
                  ->email("email", false, __('Invalid email'))
                  ->requirePresence("families", true, __("You should select at least one family"))
                  ->notEmptyArray("families", __("You should select at least one family"));
        $errors = $validator->validate($registerSubmitedValues);
        if ($errors) {
            throw new ValidationException($errors);
        }
    }
}
