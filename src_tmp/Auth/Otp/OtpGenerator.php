<?php

namespace SaQle\Auth\Otp;

use InvalidArgumentException;

class OtpGenerator {
     public function generate(int $length = 6): string {
         if($length < 4 || $length > 10) {
             throw new InvalidArgumentException('OTP length must be between 4 and 10.');
         }

         $min = 10 ** ($length - 1);
         $max = (10 ** $length) - 1;

         return (string) random_int($min, $max);
     }
}