<?php

namespace SaQle\Auth\Middleware;

use SaQle\Middleware\Interfaces\{
     InboundMiddlewareInterface,
     Pipeable
};
use SaQle\Http\Message\Message;
use SaQle\Auth\Authorization\{
     AuthorizationEval,
     GuardParser
};
use SaQle\Auth\Context\ActorContext;

class GuestOnlyMiddleware implements InboundMiddlewareInterface {

     public function inbound(Pipeable $request, ...$args) : Message {

         if(ActorContext::is_platform()){
             $checks = '__authenticated__';
             $redirect = config('saqle.routes.home');
         }else{
             $checks = $args['checks'];
             $redirect = config('auth.routes.home');
         }

         $guards = new GuardParser()->parse($checks);

         $result = AuthorizationEval::evaluate($guards);

         if($result->passed){
             return Message::redirect(route($redirect));
         }
         
         return Message::ok();
     }

}
?>