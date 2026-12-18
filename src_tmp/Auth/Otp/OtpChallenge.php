<?php

namespace SaQle\Auth\Otp;

class OtpChallenge {
     public function __construct(
         public string $id,
         public string $recipient,
         public string $purpose,
         public string $delivery,
         public string $expires_at,
         public string $resend_after,
         public int $attempts,
         public int $max_attempts,
         public int $resends = 0,
         public array $params = []
     ) {}

     public function expired(): bool {
         return strtotime($this->expires_at) <= time();
     }

     public function locked(): bool {
         return $this->attempts >= $this->max_attempts;
     }
}