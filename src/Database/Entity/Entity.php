<?php

namespace App\Database\Entity;

abstract class Entity implements \JsonSerializable
{
    public function patch(array $data): void {
        foreach(array_filter($data, "is_not_null") as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function toArray(): array {
        return array_filter((array)$this, "is_not_null");
    }

    public function toDb(): array {
        return array_map(
            function ($v) {
                if (is_bool($v)) {
                    return btos($v);
                }
                return $v;
            },
            array_filter((array)$this, "is_not_null"),
        );
    }

    public function jsonSerialize(): array {
        return (array)$this;
    }
}
