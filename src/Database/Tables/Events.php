<?php

namespace App\Database\Tables;

use App\Database\Entity\Event;
use App\Module\Exception\GenericException;

trait Events
{
    public function findAllEvents(): array {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("events")
                      ->orderByAsc("event_date");
        return hydrate(
            $this->db->execute($query)->fetchAll(\PDO::FETCH_ASSOC) ?: [],
            Event::class,
        );
    }

    public function findEventById(int $id): Event {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("events")
                      ->where(["event_id" => $id]);
        return new Event($this->db->execute($query)->fetch(\PDO::FETCH_ASSOC) ?: []);
    }

    public function findEventByDescr(string $descr): Event {
        $query = $this->db
                      ->selectQuery()
                      ->select(["*"])
                      ->from("events")
                      ->where(["description" => $descr]);
        return new Event($this->db->execute($query)->fetch(\PDO::FETCH_ASSOC) ?: []);
    }

    public function createEvent(Event $event): int {
        $eventDb = $event->toDb();
        $query = $this->db
                      ->insertQuery()
                      ->insert(array_keys($eventDb))
                      ->into("events")
                      ->values($eventDb);
        $eventId = $this->db->execute($query)->lastInsertId();
        if (!$eventId) {
            throw new GenericException(__(
                "Unable to create event %s. Check with your admin.",
                $event->description,
            ));
        }
        return $eventId;
    }

    public function updateEvent(Event $event): bool {
        $query = $this->db
                      ->updateQuery()
                      ->update("events")
                      ->set($event->toDb())
                      ->where(["event_id" => $event->event_id]);
        if ($this->db->execute($query)->rowCount() < 1) {
            throw new GenericException(__(
                "Unable to update event %s. Check with your admin.",
                $event->description,
            ));
        }
        return true;
    }

    public function deleteEvent(Event $event): bool {
        $query = $this->db
                      ->deleteQuery()
                      ->delete("events")
                      ->where(["event_id" => $event->event_id]);
        if ($this->db->execute($query)->rowCount() < 1) {
            throw new GenericException(__(
                "Unable to delete event %s. Check with your admin.",
                $event->description,
            ));
        }
        return true;
    }
}
