<?php

namespace SaQle\Security\Validation\Validators;

use SaQle\Security\Validation\Abstracts\IValidator;
use SaQle\Security\Validation\Types\ValidationResult;

class InternationalPhoneValidator extends IValidator {
     protected function threshold_type(): string {
         return 'bool';
     }

     public function validate(mixed $value, array $context = []): ValidationResult {

         //If disabled → always pass
         if($this->threshold === false) {
             return new ValidationResult(true, null);
         }

         //Must be string
         if(!is_string($value)){
             return new ValidationResult(false, "{$this->field} must be a valid international phone number.");
         }

         $value = trim($value);

         //Empty fails
         if($value === ''){
             return new ValidationResult(false, "{$this->field} must be a valid international phone number.");
         }

         //strict E.164 validation
         $pattern = '/^\+[1-9]\d{7,14}$/';

         if(!preg_match($pattern, $value)){
             return new ValidationResult(false, "{$this->field} must be in international format, e.g. +254712345678.");
         }

         return new ValidationResult(true, null);
     }
}
