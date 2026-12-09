<?php

namespace SaQle\Middleware;

use SaQle\Console\CommandContext;
use SaQle\Middleware\Interfaces\{
     InboundMiddlewareInterface,
     OutboundMiddlewareInterface
};

class ConsoleMiddlewarePipeline {

     public static function run(string $phase, CommandContext $context) {

         //get all the middleware intended to run for current command
         $middleware = app()->middleware->get('console', $context);

         $phase_class = $phase === "inbound" ? InboundMiddlewareInterface::class : OutboundMiddlewareInterface::class;

         $phase_middleware = array_filter($middleware, function($m) use ($phase_class) {
             return is_a($m::class, $phase_class, true);
         });

         return self::run_middlewares($phase, $phase_middleware, $context);
     }

     protected static function run_middlewares(string $phase, array $middlewares, CommandContext $context) {
         
         if(!$middlewares){
             return null;
         }

         foreach($middlewares as $def){

             $instance = resolve($def->class);

             $phase === 'inbound' ? $instance->inbound($context, ...$def->args) :  
             $instance->outbound($context, null, ...$def->args);

         }
         
     }
}
