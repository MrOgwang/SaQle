<?php

namespace SaQle\Auth\Authorization;

use Closure;

class AuthorizationResult {
     public function __construct(
         //whether the evaluation of all the guards passed
         public bool $passed,

         //the last guard that failed, if the evaluation failed
         public ?string $failed_guard = null,

         //the last guards that failed, if the evaluation failed
         public array $failed_guards = [] // useful for "any"
     ){}
}