<?php

namespace SaQle\Middleware;

use SaQle\Http\Request\Request;
use SaQle\Http\Response\Response;
use SaQle\Http\Message\Message;
use SaQle\Middleware\Interfaces\{
     InboundMiddlewareInterface,
     OutboundMiddlewareInterface
};

class HttpMiddlewarePipeline {

     public static function run(string $phase, Request $request, ?Response $response = null): ?Message {

         //get all the middleware intended to run for current request route
         $middleware = app()->middleware->get('http', $request);

         $phase_class = $phase === "inbound" ? InboundMiddlewareInterface::class : OutboundMiddlewareInterface::class;

         $phase_middleware = array_filter($middleware, function($def) use ($phase_class) {
             return is_a($def->class, $phase_class, true);
         });
         
         return self::run_middlewares($phase, $phase_middleware, $request, $response);

     } 

     protected static function run_middlewares(string $phase, array $middlewares, Request $request, ?Response $response = null) : Message {

         if(!$middlewares){
             return Message::ok();
         }

         foreach($middlewares as $def){

             $instance = resolve($def->class);
             
             $message = $phase === 'inbound' ? $instance->inbound($request, ...$def->args) : 
             $instance->outbound($request, $response, ...$def->args);

             if(!$message->is_success()){
                 return $message;
             }
         }

         return Message::ok();
     }
}
