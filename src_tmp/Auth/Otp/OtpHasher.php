<?php

namespace SaQle\Auth\Otp;

class OtpHasher {
     public function __construct(
        protected OtpConfig $config
     ){}

     public function hash(string $code, string $challenge_id) : string {
         return hash_hmac(
             'sha256',
             $challenge_id . ':' . $code,
             $this->config->hash_key
         );
     }

     public function verify(string $code, string $challenge_id, string $stored_hash) : bool {
         return hash_equals(
             $stored_hash,
             $this->hash($code, $challenge_id)
         );
     }
}