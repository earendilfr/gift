<?php

namespace App\Application\Admin\GlobalEvents;

use Cake\Validation\Validator;
use Cake\Validation\Validation;

use App\Database\Entity\Event;
use App\Database\Service\AdminGlobalEventsDatabaseService;
use App\Module\Exception\ValidationException;

final readonly class GlobalEventValidation
{
    public function __construct (
        private AdminGlobalEventsDatabaseService $db,
        private Validation $validation,
    ) {
    }

    public function validateGlobalEventForm (array $globalEventSubmitedValues): void {
        $validator = new Validator();
        $validator->requirePresence("description", true, __("Field is required"))
                  ->notEmptyString("description", __("Event description is required"))
                  ->maxLength("description", 255, __("Maximum length is %d", 255))
                  ->add("description", "descriptionIsUnique", [
                      "rule" => function ($value, $context): bool {
                          $event = $this->db->findGlobalEventByDescr($value);
                          return !(is_a($event, Event::class) &&
                              (int)$event->event_id !== (int)$context["data"]["event_id"]);
                      },
                      "message" => __("Global Event description already exist"),
                  ])
                  ->requirePresence("event_date", true, __("Field is required"))
                  ->add("event_date", "dateOrDatetime",[
                      "rule" => function ($value, $context): bool {
                          return $this->validation->datetime($value) || $this->validation->date($value);
                      },
                      "message" => __("Global Event require a valide date"),
                  ])
                  ->add("event_date", "dateRecurringOrFuture", [
                      "rule" => function ($value, $context): bool {
                          $eventDate = new \DateTime($value);
                          $currentDate = new \DateTime();
                          return ((bool)$context["data"]["recurring"] || $eventDate > $currentDate);
                      },
                      "message" => __("Date should be in future or recurring"),
                  ]);
        $errors = $validator->validate($globalEventSubmitedValues);
        if ($errors) {
            throw new ValidationException($errors);
        }
    }
}
