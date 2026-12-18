<?php

namespace SaQle\Auth\Otp;

use RuntimeException;
use SaQle\Core\Notifications\Mail\Mailable;
use SaQle\Auth\Otp\OtpChallenge;

abstract class OtpMail extends Mailable {

     public function __construct(
         private OtpChallenge $challenge
     ){}

     protected function challenge() : OtpChallenge {
         return $this->challenge;
     }

     abstract public function build() : void;
}