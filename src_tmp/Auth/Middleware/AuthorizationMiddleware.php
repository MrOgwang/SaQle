<?php
namespace SaQle\Auth\Middleware;

use SaQle\Middleware\Interfaces\{
     InboundMiddlewareInterface,
     Pipeable
};
use SaQle\Auth\Authorization\GuardEvaluator;
use SaQle\Auth\Exceptions\AuthorizationException;
use SaQle\Http\Message\Message;

/**
* This middleware checks that the user meets route permissions
*/
class AuthorizationMiddleware implements InboundMiddlewareInterface {
     
      public function inbound(Pipeable $request) : Message {

         $result = GuardEvaluator::authorize($request->route->guards ?? []);

         if(!$result->passed){
             if($result->on_fail){
                 call_user_func($result->on_fail);
             }

             throw new AuthorizationException('Unauthorized');
         }

         return Message::ok();
     }
}