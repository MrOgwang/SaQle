<?php

namespace SaQle\Auth\Otp;

use SaQle\Auth\Otp\Interfaces\OtpRateLimiterInterface;
use SaQle\Core\Support\Db;
use SaQle\Auth\Models\OtpRateLimit;
use InvalidArgumentException;
use Throwable;

class OtpRateLimiter implements OtpRateLimiterInterface {
	 public function consume(string $key, int $limit, int $window): bool {

	 	 if($limit < 1 || $window < 1){
             throw new InvalidArgumentException('Limit and window must be greater than zero.');
         }

         //hash the supplied key before storing it.
         $rate_key = hash('sha256', $key);

         return Db::using(system_connection())->transaction(
             function() use ($rate_key, $limit, $window){

                 $now = time();

                 //find the existing rate-limit record.
                 $record = OtpRateLimit::using(system_connection())->get()
                 ->lock_for_update()
                 ->where('identifier__eq', $rate_key)
                 ->first_or_null();

                 //create the record if it doesn't exist.
                 if(!$record){
                     try{
                         $record = OtpRateLimit::using(system_connection())->create([
                             'identifier' => $rate_key,
                             'attempts' => 0,
                             'window_started_at' => $now
                         ])->now();
                     }catch(Throwable $e){
                         //another request may have inserted the same identifier concurrently.
                         throw $e;
                     }
                 }

                 //check whether the limit has been reached.
                 if($record->attempts >= $limit){
                     return false;
                 }

                 $update_data = [
                 	 'attempts' => $record->attempts
                 ];

                 //determine whether the current window has expired.
                 $window_expires_at = $record->window_started_at + $window;

                 if($now >= $window_expires_at){
                     //start a fresh window.
                 	 $update_data['attempts'] = 0;
                 	 $update_data['window_started_at'] = $now;
                 }

                 //consume one attempt.
                 $update_data['attempts'] = $update_data['attempts'] + 1;

                 OtpRateLimit::using(system_connection())->update($update_data)->now();

                 return true;
             }
         );
	 }
}