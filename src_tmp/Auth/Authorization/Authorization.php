<?php

namespace SaQle\Auth\Authorization;

use Closure;
use SaQle\Auth\Exceptions\AuthorizationException;

final class Authorization {

     protected static array $guards = [];

     protected static ?Closure $before = null;

     protected static ?Closure $after = null;

     public static function before(Closure $callback): void {
         self::$before = $callback;
     }

     public static function after(Closure $callback): void {
         self::$after = $callback;
     }

     protected static function run_before(Guard $guard, $user, ...$args): ?bool {

         if(!self::$before){
             return null;
         }

         $result = self::$before($user, $guard, ...$args);

         if($result !== null){
             return (bool)$result;
         }

         return null;
     }

     public static function add(string $name, string $class): void {
         self::$guards[$name] = $class;
     }

     private static function get_guard_instance(string $name){
         $guard_class = self::$guards[$name];

         return new $guard_class();
     }

     public static function check(string $name, $user = null, ...$args): bool {

         $guard = self::get_guard_instance($name);

         $resolved_user = $user ?? resolve('request')->user;

         if($guard->interceptable()){
             $before = self::run_before($guard, $resolved_user, ...$args);

             if($before !== null){
                 return $before;
             }
         }

         return $guard->check($resolved_user, ...$args);
     }

     public static function fail(string $name) : mixed {

         $guard = self::get_guard_instance($name);

         $guard->onfail(request());
     }

     public static function enforce(string $name, $user = null, ...$args): true {
         if(!self::check($name, $user, ...$args)){
             return self::fail($name);
         }

         return true;
     }
}
