<?php

namespace App\Database\Entity;

use App\Database\Entity\Entity;

class User extends Entity
{
    public ?int $user_id;
    public ?string $username;
    public ?string $password {
        get { return $this->password;  }
        set(#[\SensitiveParameter] ?string $password) { 
            $this->password = !is_null($password) && password_needs_rehash($password, PASSWORD_ARGON2ID) ?
                password_hash($password, PASSWORD_ARGON2ID) :
                $password;
        }
    }
    public ?string $fullname;
    public ?string $email;
    public ?bool $approved;
    public ?bool $admin;
    public ?bool $need_password_change;

    public function __construct(array $userData = []) {
        $this->user_id = $userData["user_id"] ?? null;
        $this->username = $userData["username"] ?? null;
        $this->password = $userData["password"] ?? null;
        $this->fullname = $userData["fullname"] ?? null;
        $this->email = $userData["email"] ?? null;
        $this->approved = $userData["approved"] ?? null;
        $this->admin = $userData["admin"] ?? null;
        $this->need_password_change = $userData["need_password_change"] ?? null;
    }

    public function checkPassword(
        #[\SensitiveParameter] string $password,
    ): bool {
        return password_verify($password, $this->password);
    }

    public function reinitPassword(): string {
        $newPassword = generatePassword();
        $this->password = $newPassword;
        $this->need_password_change = true;
        return $newPassword;
    }
}
