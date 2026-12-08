<?php
namespace SaQle\Auth\Authorization;

/**
 * Evaluate guards provided in the form of 
 * Abstract Syntax Tree (AST)
 * */

use RuntimeException;

final class AuthorizationEval {

     public static function evaluate(array $ast) : AuthorizationResult {
         if(!$ast){
             return new AuthorizationResult(true);
         }
         
         return self::evaluate_node($ast);
     }

     private static function evaluate_node(array $node) : AuthorizationResult {
         return match ($node['type']){
             'guard' => self::evaluate_guard($node),
             'and' => self::evaluate_and($node),
             'or' => self::evaluate_or($node),
             'not' => self::evaluate_not($node),
             default => throw new RuntimeException("Unknown node type '{$node['type']}'")
         };
     }

     //guard node
     private static function evaluate_guard(array $node) : AuthorizationResult {
         
         $guard = $node['value'];

         if(Authorization::check($guard)){
             return new AuthorizationResult(true);
         }

         return new AuthorizationResult(
             passed:       false,
             failed_guard: $guard,
             failed_guards: [$guard]
         );
     }

     //and node
     private static function evaluate_and(array $node) : AuthorizationResult {
         $left = self::evaluate_node($node['left']);

         if(!$left->passed){
             return $left;
         }

         $right = self::evaluate_node($node['right']);

         if(!$right->passed){
             return $right;
         }

         return new AuthorizationResult(true);
     }

     /**
     * Or node
     *
     * First pass wins.
     * If all fail:
     * - collect failures
     * - choose ONE failure handler
     */
     private static function evaluate_or(array $node) : AuthorizationResult {
         $left = self::evaluate_node($node['left']);

         if($left->passed){
             return $left;
         }

         $right = self::evaluate_node($node['right']);

         if($right->passed){
             return $right;
         }

         $failed_guards = array_merge($left->failed_guards, $right->failed_guards);

         return new AuthorizationResult(
             passed:        false,
             failed_guard:  $left->failed_guard,
             failed_guards: $failed_guards
         );
     }

     //not node
     private static function evaluate_not(array $node) : AuthorizationResult {
         $child = self::evaluate_node($node['child']);

         //invert results
         if(!$child->passed){
             return new AuthorizationResult(true);
         }

         return new AuthorizationResult(
             passed:        false,
             failed_guard:  $child->failed_guard,
             failed_guards: $child->failed_guards
         );
     }
}