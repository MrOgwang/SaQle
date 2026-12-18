<?php

namespace SaQle\Auth\Otp;

use SaQle\Auth\Otp\Interfaces\OtpRepositoryInterface;
use SaQle\Core\Support\Db;
use SaQle\Auth\Models\{
	 OtpScope,
	 OtpChallenge
};
use Closure;

class OtpRepository implements OtpRepositoryInterface{
	 
	 public function transaction(Closure $callback) : mixed {
	 	   return Db::using(system_connection())->transaction($callback);
	 }

	 public function lock_scope(string $recipient, string $purpose) : void {

	 	 $this->transaction(function() use ($recipient, $purpose){
	 	 	 $scope_hash = hash('sha256', strtolower(trim($recipient)).':'.$purpose);

		 	 $scope = OtpScope::using(system_connection())->get()->lock_for_update()
		 	 ->where('scope_hash__eq', $scope_hash)->first_or_null();

		 	 if(!$scope){
		 	 	 OtpScope::using(system_connection())->create([
		 	 	 	 'scope_hash' => $scope_hash,
		 	 	 	 'recipient' => $recipient,
		 	 	 	 'purpose' => $purpose
		 	 	 ])->now();

		 	 	 $scope = OtpScope::using(system_connection())->get()->lock_for_update()
		 	     ->where('scope_hash__eq', $scope_hash)->first_or_null();
		 	 }
	 	 });
	 }

	 public function find(string $id): ?array {

	 	 $challenge = OtpChallenge::using(system_connection())->get()
	 	 ->where('id__eq', $id)->limit(1)->first_or_null();

	 	 if($challenge === null){
	 	 	 return null;
	 	 }

	 	 return $challenge->get_data();
	 }

	 public function find_for_update(string $id): ?array {
	 	 $challenge = OtpChallenge::using(system_connection())->get()->lock_for_update()
	 	 ->where('id__eq', $id)->limit(1)->first_or_null();

	 	 if($challenge === null){
	 	 	 return null;
	 	 }

	 	 return $challenge->get_data();
	 }

	 public function latest_for(string $recipient, string $purpose) : ?array {
	 	 $challenge = OtpChallenge::using(system_connection())->get()
	 	 ->where('recipient__eq', $recipient)
	 	 ->where('purpose__eq', $purpose)
	 	 ->order([config('db.table.created_at_column')], 'DESC')
	 	 ->limit(1)
	 	 ->first_or_null();

	 	 if($challenge === null){
	 	 	 return null;
	 	 }

	 	 return $challenge->get_data();
	 }

	 public function create(array $data): void {
	 	 OtpChallenge::using(system_connection())->create($data)->now();
	 }

	 public function invalidate_active(string $recipient, string $purpose) : void {
	 	 OtpChallenge::using(system_connection())->update([
	 	 	 'invalidated_at' => time()
	 	 ])
	 	 ->where('recipient__eq', $recipient)
	 	 ->where('purpose__eq', $purpose)
	 	 ->where('consumed_at__eq', null)
	 	 ->where('invalidated_at__eq', null)
	 	 ->now();
	 }

	 public function increment_attempts(string $id): void {
	 	 Db::using(system_connection())->transaction(function() use ($id){

	 	 	 $challenge = OtpChallenge::using(system_connection())->get()
	 	 	 ->lock_for_update()
	 	 	 ->where('id__eq', $id)
	 	 	 ->first_or_fail();

	 	 	 OtpChallenge::using(system_connection())->update([
	 	 	 	 'attempts' => $challenge->attempts + 1
	 	 	 ])
	 	 	 ->where('id__eq', $id)
	 	 	 ->now();
	 	 });
	 }

	 public function consume(string $id): void {
	 	 OtpChallenge::using(system_connection())->update([
	 	 	 'consumed_at' => time()
	 	 ])
	 	 ->where('id__eq', $id)
	 	 ->now();
	 }

	 public function revoke(string $id): void {
	 	 OtpChallenge::using(system_connection())->update([
	 	 	 'invalidated_at' => time()
	 	 ])
	 	 ->where('id__eq', $id)
	 	 ->where('consumed_at__eq', null)
	 	 ->where('invalidated_at__eq', null)
	 	 ->now();
	 }

	 public function delete_expired() : void {

	 }
}