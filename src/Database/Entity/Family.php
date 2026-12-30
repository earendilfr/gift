<?php

namespace App\Database\Entity;

use App\Database\Entity\Entity;

class Family extends Entity
{
    public ?int $family_id;
    public ?string $familyname;

    public function __construct (array $familyData = []) {
        $this->family_id = $familyData["family_id"] ?? null;
        $this->familyname = $familyData["familyname"] ?? null;
    }
}
