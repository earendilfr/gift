<?php

namespace App\Application\Authentication;

use Cake\Validation\Validator;

use App\Module\Exception\ValidationException;

final readonly class LoginValidation
{
    public function __construct (
    ) {
    }

    public function validateLogin(array $userLoginValues): void {
        $validator = new Validator();
        $validator->requirePresence("username", true, __("Field is required"))
                  ->notEmptyString("username", __("Invalid username"))
                  ->requirePresence("password", true, __("Field is required"))
                  ->notEmptyString("password", __("Invalid password"));

        $errors = $validator->validate($userLoginValues);
        if ($errors) {
            throw new ValidationException($errors);
        }
    }

    public function validatePasswordReset(array $userPasswordResetValues): void {
        $validator = new Validator();
        $validator->requirePresence("email", true, __("Field is required"))
                  ->email("email", false, __("Invalid email"));

        $errors = $validator->validate($userPasswordResetValues);
        if ($errors) {
            throw new ValidationException($errors);
        }
    }
}
