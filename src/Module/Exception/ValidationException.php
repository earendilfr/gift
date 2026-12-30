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
        $this->validationErrors = $this->transformCakephpValidationErrorsToOutputFormat($validationErrors);
    }

    private function transformCakephpValidationErrorsToOutputFormat(
        array $validationErrors,
    ): array {
        $output = [];
        foreach($validationErrors as $fieldName => $fieldErrors) {
            foreach($fieldErrors as $ruleName => $ruleMessage) {
                $message = is_array($ruleMessage) ?
                    implode(", ", $ruleMessage) :
                    $ruleMessage;
                $output[$fieldName][] = $message;
            }
        }
        return $output;
    }
}
