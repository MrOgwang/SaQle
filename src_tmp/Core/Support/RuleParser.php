<?php

namespace SaQle\Core\Support;

final class RuleParser {

     /**
     * Converts rule strings into structured rules.
     *
     * Rules:
     * 1. No threshold → true
     * 2. 'choices', 'mime_types', 'extensions' with comma-separated values → array
     * 3. Everything else → raw threshold string
     */
     public static function parse(array $rules): array {
         $parsed = [];

         foreach($rules as $key => $rule){

             //associative rule: ['max' => 100]
             if(is_string($key)){
                 $parsed[$key] = $rule;
                 continue;
             }

             //split only on first colon
             $parts = explode(':', $rule, 2);

             $rule_name = trim($parts[0]);

             //If no threshold specified → bool true
             if(!isset($parts[1]) || trim($parts[1]) === ''){
                 $parsed[$rule_name] = true;
                 continue;
             }

             $threshold = trim($parts[1]);

             //Special handling for choices
             if(in_array($rule_name, ['choices', 'mime_types', 'extensions'])){
                 $parsed[$rule_name] = array_map(
                    'trim',
                    explode(',', $threshold)
                 );
                 continue;
             }

             //Everything else → raw threshold
             $parsed[$rule_name] = self::normalize_value($threshold);
         }

         return $parsed;
     }

     private static function normalize_value(mixed $value): mixed {

         if(!is_string($value)){
             return $value;
         }

         return match(strtolower($value)){
             'true'  => true,
             'false' => false,
             'null'  => null,
             default => is_numeric($value)
                ? (str_contains($value, '.') ? (float)$value : (int)$value)
                : $value
         };
     }
}