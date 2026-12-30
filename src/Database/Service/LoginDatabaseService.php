<?php

namespace App\Database\Service;

use App\Database\Entity\User;
use App\Database\Service\Service;
use App\Database\Tables\Users;
use App\Module\Exception\GenericException;

final readonly class LoginDatabaseService extends Service
{
    use Users;

    public function authenticate(
        #[\SensitiveParameter] string $username,
        #[\SensitiveParameter] string $password,
    ): User {
        $user = $this->findUserByName($username);
        if (!$user->user_id) {
            throw new GenericException(__("User %s is unknown.", $username));
        } elseif (!$user->checkPassword($password)) {
            throw new GenericException(__("Wrong password for the user %s", $username));
        } elseif (!$user->approved) {
            throw new GenericException(__("User %s is not approved", $username));
        }
        return $user;
    }
}
