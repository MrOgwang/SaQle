<?php
namespace SaQle\Auth\Middleware;

use SaQle\Middleware\Interfaces\{
     InboundMiddlewareInterface,
     Pipeable
};
use SaQle\Auth\Authorization\{
     AuthorizationEval,
     Authorization
};
use SaQle\Auth\Exceptions\AuthorizationException;
use SaQle\Http\Message\Message;

/**
* This middleware checks that the user meets route permissions
*/
class AuthorizationMiddleware implements InboundMiddlewareInterface {
     
      public function inbound(Pipeable $request, ...$args) : Message {

         $result = AuthorizationEval::evaluate($request->route->guards ?? []);

         if(!$result->passed){
             Authorization::fail($result->failed_guard);
         }

         return Message::ok();
     }
}