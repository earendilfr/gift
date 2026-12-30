<?php

namespace App\Module\Setting;

final class Settings
{
    public function __construct (
        private array $settings,
    ) {
        foreach($settings as $key => $value) {
            $this->{$key} = $value;
        }
    }
}
