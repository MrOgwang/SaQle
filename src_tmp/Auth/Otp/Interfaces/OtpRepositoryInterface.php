<?php

namespace SaQle\Auth\Otp\Interfaces;

use Closure;

interface OtpRepositoryInterface {

     public function transaction(Closure $callback): mixed;

     /**
      * Lock the recipient/purpose scope against concurrent issuance.
      * 
      * Prevents more than one valid otp existing for the same recipient
      * and the same purpose.
      * */
     public function lock_scope(string $recipient, string $purpose) : void;

     public function find(string $id): ?array;

     //must lock the challenge row FOR UPDATE.
     public function find_for_update(string $id): ?array;

     public function latest_for(string $recipient, string $purpose) : ?array;

     public function create(array $data): void;

     public function invalidate_active(string $recipient, string $purpose) : void;

     public function increment_attempts(string $id): void;

     public function consume(string $id): void;

     public function revoke(string $id): void;

     public function delete_expired() : void;
}