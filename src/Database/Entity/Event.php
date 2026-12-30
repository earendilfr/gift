<?php

namespace App\Database\Entity;

class Event extends Entity
{
    public ?int $event_id;
    public ?int $user_id;
    public ?string $description;
    public ?string $event_date {
        get { return $this->event_date; }
        set (?string $event_date) {
            if ($event_date = \DateTime::createFromFormat('Y-m-d', $event_date)) {
                $this->event_date = $event_date->format('Y-m-d');
            }
        }
    }
    public ?bool $recurring;

    public function __construct (array $eventData = []) {
        $this->event_id = $eventData["event_id"] ?? null;
        $this->user_id = $eventData["user_id"] ?? null;
        $this->description = $eventData["description"] ?? null;
        $this->event_date = $eventData["event_date"] ?? null;
        $this->recurring = $eventData["recurring"] ?? null;
    }
}
