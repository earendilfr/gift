<?php

namespace App\Database\Service;

use App\Database\Entity\Event;
use App\Database\Tables\Events;
use App\Module\Exception\GenericException;

final readonly class AdminGlobalEventsDatabaseService extends Service
{
    use Events;

    public function findAllGlobalEvents(): array {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("events")
                      ->whereNull(["user_id"])
                      ->orderByAsc("event_date");
        return hydrate(
            $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC) ?: [],
            Event::class,
        );
    }

    public function findGlobalEventById(int $id): Event {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("events")
                      ->whereNull(["user_id"])
                      ->where(["event_id" => $id]);
        return new Event($this->db->execute($query)->fetch(\PDO::FETCH_ASSOC) ?: []);
    }
    
    public function findGlobalEventByDescr(string $descr): Event {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("events")
                      ->whereNull(["user_id"])
                      ->where(["description" => $descr]);
        return new Event($this->db->execute($query)->fetch(\PDO::FETCH_ASSOC) ?: []);
    }
}
