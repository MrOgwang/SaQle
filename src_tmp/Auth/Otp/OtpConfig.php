<?php

namespace SaQle\Auth\Otp;

use InvalidArgumentException;

class OtpConfig {
     public function __construct(
         public bool $enabled = true,
         public int $length = 6,
         public int $expires_in = 300,
         public int $max_attempts = 5,
         public int $resend_cooldown = 60,
         public int $max_resends = 3,
         public string $hash_key = ''
     ){
        $this->validate();
     }

     protected function validate(): void {
         if($this->length < 4 || $this->length > 10) {
             throw new InvalidArgumentException('OTP length must be between 4 and 10.');
         }

         if($this->expires_in < 30) {
             throw new InvalidArgumentException('OTP expiration must be at least 30 seconds.');
         }

         if($this->max_attempts < 1){
             throw new InvalidArgumentException('Maximum attempts must be at least 1.');
         }

         if($this->resend_cooldown < 0 || $this->max_resends < 0) {
             throw new InvalidArgumentException('Invalid resend configuration.');
         }

         if($this->hash_key === '') {
             throw new \InvalidArgumentException('An OTP hashing key must be configured.');
         }
     }
}