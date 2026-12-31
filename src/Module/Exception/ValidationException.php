<?php

namespace App\Module\Exception;

class ValidationException extends \RuntimeException
{
    public readonly array $validationErrors;

    public function __construct (
        array $validationErrors,
        string $message = "Validation errors",
    ) {
        parent::__construct($message);
        $this->validationErrors = $this->validationErrorFormat($validationErrors);
    }

    private function validationErrorFormat(
        array $validationErrors,
    ): array {
        $output = [];
        foreach($validationErrors as $fieldName => $fieldErrors) {
            foreach(array_values($fieldErrors) as $ruleMessage) {
                $message = is_array($ruleMessage) ?
                    implode(", ", $ruleMessage) :
                    $ruleMessage;
                $output[$fieldName][] = $message;
            }
        }
        return $output;
    }
}
