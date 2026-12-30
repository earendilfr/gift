<?php

namespace App\Database\Tables;

use App\Database\Entity\User;
use App\Module\Exception\GenericException;

trait Users
{
    public function findAllUsers(): array  {
        $query = $this->db
                    ->selectQuery()
                    ->select(["*"])
                    ->from("users")
                    ->orderByAsc("username");
        return hydrate(
            $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC) ?: [],
            User::class,
        );
    }

    public function findUserById(int $id): User {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("users")
                      ->where(["user_id" => $id]);
        return new User($this->db->execute($query)->fetch(\PDO::FETCH_ASSOC) ?: []);
    }

    public function findUserByName(string $name): User {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("users")
                      ->where(["username" => $name]);
        return new User($this->db->execute($query)->fetch(\PDO::FETCH_ASSOC) ?: []);
    }

    public function createUser(User $user): int {
        $userDb = $user->toDb();
        $query = $this->db
                      ->insertQuery()
                      ->insert(array_keys($userDb))
                      ->values($userDb)
                      ->into("users");
        if (!$user_id = $this->db->execute($query)->lastInsertId()) {
            throw new GenericException(
                __("Unable to create user %s. Check with your admin.", $user->username),
            );
        }
        return $user_id;
    }

    public function updateUser(User $user): bool {
        $query = $this->db
                      ->updateQuery()
                      ->update("users")
                      ->set($user->toDb())
                      ->where(["user_id" => $user->user_id]);
        if(!$count = $this->db->execute($query)->rowCount()) {
            throw new GenericException(
                __("Unable to update user %s. Check with your admin.", $user->username),
            );
        }
        return $count > 0;
    }

    public function deleteUser(User $user): bool {
        $query = $this->db
                      ->deleteQuery()
                      ->delete("users")
                      ->where(["user_id" => $user->user_id]);
        if (!$count = $this->db->execute($query)->rowCount()) {
            throw new GenericException(
                __("Unable to delete user %s. Check with your admin.", $user->username),
            );
        }
        return $count > 0;
    }
}
