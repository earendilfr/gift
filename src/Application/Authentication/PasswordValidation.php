<?php

namespace App\Application\Authentication;

use Cake\Validation\Validator;

use App\Module\Exception\ValidationException;

final readonly class PasswordValidation
{
    public function __construct (
    ) {
    }

    public function validateNewPassword(array $newPasswordValues): void {
        $validator = new Validator();
        $validator->requirePresence("newpassword", true, __("Field is required"))
                  ->notEmptyString("newpassword", __("Invalid password"))
                  ->minLength("newpassword", 12, __("Minimum length is %d", 12))
                  ->add("newpassword", "passwordHasLower", [
                      "rule" => function($value, $context): bool {
                          return preg_match("/[a-z]/", $value) === 1;
                      },
                      "message" => __("Password should contain at least 1 lowercase"),
                  ])
                  ->add("newpassword", "passwordHasUpper", [
                      "rule" => function($value, $context): bool {
                          return preg_match("/[A-Z]/", $value) === 1;
                      },
                      "message" => __("Password should contain at least 1 uppercase"),
                  ])
                  ->add("newpassword", "passwordHasNumber", [
                      "rule" => function($value, $context): bool {
                          return preg_match("/[0-9]/", $value) === 1;
                      },
                      "message" => __("Password should contain at least 1 number"),
                  ])
                  ->add("newpassword", "passwordHasSpecial", [
                      "rule" => function($value, $context): bool {
                          return preg_match("/\W/", $value) === 1;
                      },
                      "message" => __("Password should contain at least 1 special"),
                  ])
                  ->requirePresence("newpasswordconf", true, __("Field is required"))
                  ->add("newpasswordconf", "passwordConfSame", [
                      "rule" => function($value, $context): bool {
                          return $value === $context["data"]["newpassword"];
                      },
                      "message" => __("Password and confirm password are not identicals"),
                  ]);
        $errors = $validator->validate($newPasswordValues);
        if ($errors) {
            throw new ValidationException($errors);
        }
    }
}
