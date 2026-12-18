<?php

namespace SaQle\Auth\Otp;

use RuntimeException;
use SaQle\Core\Notifications\Interfaces\Notifier;

class Otp {

     protected static ?OtpManager $manager = null;

     protected static function manager(): OtpManager {
         if(!static::$manager){
             static::$manager = resolve(OtpManager::class);
         }

         return static::$manager;
     }

     public static function send(string $recipient, string $purpose, string $delivery, array $params = []): OtpChallenge {
         return static::manager()->send($recipient, $purpose, $delivery, $params);
     }

     public static function verify(string $challenge_id, string $code) : OtpResult {
         return static::manager()->verify(
             $challenge_id,
             $code
         );
     }

     public static function resend(string $challenge_id) : OtpChallenge {
         return static::manager()->resend($challenge_id);
     }
}