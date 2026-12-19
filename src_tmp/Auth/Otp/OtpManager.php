<?php

namespace SaQle\Auth\Otp;

use SaQle\Auth\Otp\Interfaces\OtpRepositoryInterface;
use SaQle\Auth\Otp\Interfaces\OtpDeliveryInterface;
use SaQle\Auth\Otp\Interfaces\OtpRateLimiterInterface;
use SaQle\Auth\Otp\Exceptions\OtpDeliveryException;
use SaQle\Auth\Otp\Exceptions\OtpException;
use SaQle\Core\Notifications\Interfaces\Notifier;

use Throwable;

class OtpManager {
     public function __construct(
         protected OtpConfig $config,
         protected OtpGenerator $generator,
         protected OtpHasher $hasher,
         protected OtpRepositoryInterface $repository,
         protected OtpRateLimiterInterface $limiter
     ){}

     //Generate and send an OTP.
     public function send(string $recipient, string $purpose, string $delivery, array $params = []) : OtpChallenge {

         $id = bin2hex(random_bytes(32));
         
         try{ 

             $this->assert_enabled();

             $this->validate_input($recipient, $purpose);

             $rate_key = 'otp:send:'.hash('sha256', strtolower(trim($recipient)).':'.$purpose);
             $limit = config('auth.otp.rate_limits.send.limit', 5);
             $window = config('auth.otp.rate_limits.send.window', 3600);

             if(!$this->limiter->consume($rate_key, $limit, $window)){
                 throw new OtpException('Too many OTP requests. Please try again later.');
             }

             $code = $this->generator->generate($this->config->length);

             $now = time();

             $expires_at = $now + $this->config->expires_in;

             $resend_after = $now + $this->config->resend_cooldown;

             $challenge_data = null;

             $this->repository->transaction(
                 function () use (
                     $recipient,
                     $purpose,
                     $delivery,
                     $id,
                     $code,
                     $now,
                     $expires_at,
                     $resend_after,
                     $params,
                     &$challenge_data,
                 ){

                     $this->repository->lock_scope($recipient, $purpose);

                     $previous = $this->repository->latest_for($recipient, $purpose);

                     $resends = 0;

                     if($previous){

                         $previousresend_after = strtotime($previous['resend_after']);

                         if($previousresend_after !== false && $previousresend_after > $now){
                             throw new OtpException('Please wait before requesting another OTP.');
                         }

                         $resends = ((int)$previous['resends']) + 1;

                         if($resends > $this->config->max_resends){
                             throw new OtpException('Maximum OTP resend limit reached.');
                         }
                     }

                     $this->repository->invalidate_active($recipient, $purpose);

                     $data = [
                         'id' => $id,
                         'recipient' => $recipient,
                         'purpose' => $purpose,
                         'delivery' => $delivery,
                         'code_hash' => $this->hasher->hash($code, $id),
                         'attempts' => 0,
                         'max_attempts' => $this->config->max_attempts,
                         'resends' => $resends,
                         'expires_at' => $expires_at,
                         'resend_after' => $resend_after,
                         'consumed_at' => null,
                         'invalidated_at' => null,
                         'params' => json_encode($params)
                     ];

                     $this->repository->create($data);

                     $challenge_data = $data;
                 }
             );

             $challenge = $this->make_challenge($challenge_data, $code);

             $delivery_instance = new $delivery($challenge);

             $delivery_instance->send();

         }catch(Throwable $e){
             //do not leave a usable challenge when delivery fails.
             $this->repository->revoke($id); 

             throw new OtpDeliveryException('Unable to deliver OTP.', previous: $e);
         }

         return $challenge;
     }

     //resend an existing challenge.
     public function resend(string $id): OtpChallenge {

         $challenge = $this->repository->find($id);

         if(!$challenge){
             throw new OtpException('OTP challenge not found.');
         }

         if($challenge['consumed_at'] !== null || $challenge['invalidated_at'] !== null){
             throw new OtpException('This OTP challenge is no longer active.');
         }

         return $this->send(
             recipient: $challenge['recipient'],
             purpose:   $challenge['purpose'],
             delivery:  $challenge['delivery'],
             params:    json_decode($challenge['params'])
         );
     }

     //Verify an OTP.
     public function verify(string $id, string $code) : OtpResult {

         $this->assert_enabled();

         if(!preg_match('/^\d{4,10}$/', $code)) {
             return new OtpResult('invalid');
         }

         $rate_key = 'otp:verify:'.hash('sha256', $id);
         $limit = config('auth.otp.rate_limits.verify.limit', 10);
         $window = config('auth.otp.rate_limits.verify.window', 300);

         if(!$this->limiter->consume($rate_key, $limit, $window)){
             return new OtpResult('locked');
         }

         return $this->repository->transaction(
             function() use ($id, $code){

                 $record = $this->repository->find_for_update($id);

                 if(!$record){
                     return new OtpResult('not_found');
                 }

                 if($record['consumed_at'] !== null){
                     return new OtpResult('already_used');
                 }

                 if($record['invalidated_at'] !== null){
                     return new OtpResult('not_found');
                 }

                 if($record['expires_at'] <= time()){
                     return new OtpResult('expired');
                 }

                 if((int) $record['attempts'] >= (int) $record['max_attempts']){
                     return new OtpResult('locked');
                 }

                 if(!$this->hasher->verify($code, $id, $record['code_hash'])){

                     $this->repository->increment_attempts($id);

                     $attempts = ((int)$record['attempts']) + 1;

                     if($attempts >= (int) $record['max_attempts']){
                         return new OtpResult('locked');
                     }

                     return new OtpResult('invalid');
                 }

                 $this->repository->consume($id);

                 return new OtpResult('verified', $this->make_challenge($record, $code));
             }
         );
     }

     protected function make_challenge(array $data, string $code) : OtpChallenge {

         $params = json_decode($data['params']);
         $params['code'] = $code;
         $params['expires_in'] = $this->config->expires_in;

         return new OtpChallenge(
             id: $data['id'],
             recipient: $data['recipient'],
             purpose: $data['purpose'],
             delivery: $data['delivery'],
             expires_at: $data['expires_at'],
             resend_after: $data['resend_after'],
             attempts: (int) $data['attempts'],
             max_attempts: (int) $data['max_attempts'],
             resends: (int) $data['resends'],
             params: $params
         );
     }

     protected function validate_input(string $recipient, string $purpose) : void {
         if(trim($recipient) === ''){
             throw new OtpException('OTP recipient cannot be empty.');
         }

         if(!preg_match('/^[a-zA-Z0-9_.-]{2,64}$/', $purpose)){
             throw new OtpException('Invalid OTP purpose.');
         }
     }

     protected function assert_enabled() : void{
         if(!$this->config->enabled){
             throw new OtpException('OTP functionality is disabled.');
         }
     }
}