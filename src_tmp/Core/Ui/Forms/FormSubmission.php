<?php
declare(strict_types=1);

namespace SaQle\Core\Ui\Forms;

use RuntimeException;

final class FormSubmission {
     public function __construct(
         //the values submitted
         private readonly array $values,

         //the validated values
         private readonly array $validated,

         //validation errors
         private readonly array $errors,

         //whether form is submitted or not
         private readonly bool  $submitted,
     ){}

     public function is_submitted(): bool {
         return $this->submitted;
     }

     public function is_valid(): bool {
         return $this->submitted && empty($this->errors);
     }

     public function values(): array {
         return $this->values;
     }

     public function validated(): array {
         if(!$this->is_valid()){
             throw new RuntimeException('Cannot retrieve validated data from an invalid submission.');
         }

         return $this->validated;
     }

     public function errors(): array {
         return $this->errors;
     }

     public function has_errors(): bool {
         return !empty($this->errors);
     }

     public function value(string $name, mixed $default = null): mixed {
         return $this->values[$name] ?? $default;
     }
}