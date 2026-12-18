<?php

namespace SaQle\Auth\Otp;

class OtpResult {
     public function __construct(
         public string $status,
         public ?OtpChallenge $challenge = null
     ) {}

     public function verified() : bool {
         return $this->status === 'verified';
     }

     public function invalid() : bool {
         return $this->status === 'invalid';
     }

     public function expired() : bool {
         return $this->status === 'expired';
     }

     public function locked() : bool {
         return $this->status === 'locked';
     }

     public function not_found() : bool {
         return $this->status === 'not_found';
     }

     public function already_used() : bool {
         return $this->status === 'already_used';
     }
}