<?php

namespace App\Application\Admin\Users;

use Cake\Validation\Validator;

use App\Database\Entity\User;
use App\Database\Service\AdminUsersDatabaseService;
use App\Module\Exception\ValidationException;

final readonly class UserValidation
{
    public function __construct (
        private AdminUsersDatabaseService $db,
    ) {
    }

    public function validateUserForm(array $userSubmitedValues): void {
        $validator = new Validator();
        $validator->requirePresence("username", true, __("Field is required"))
                  ->notEmptyString("username", __("Username is required"))
                  ->minLength("username", 3, __("Minimum length is %d", 3))
                  ->maxLength("username", 50, __("Maximum length is %d", 50))
                  ->add("username", "usernameIsUnique", [
                      "rule" => function ($value, $context): bool {
                          $user = $this->db->findUserByName($value);
                          return !(is_a($user, User::class) && 
                              (int)$user->user_id !== (int)$context["data"]["user_id"]);
                      },
                      "message" => __("Username already exist"),
                  ])
                  ->requirePresence("email", true, __("Field is required"))
                  ->notEmptyString("email", __("Email is required"))
                  ->maxLength("email", 255, __("Maximum length is %d", 255))
                  ->email("email", false, __('Invalid email'))
                  ->maxLength("fullname", 100, __("Maximum length is %d", 100));

        $errors = $validator->validate($userSubmitedValues);
        if ($errors) {
            throw new ValidationException($errors);
        }
    }
}
