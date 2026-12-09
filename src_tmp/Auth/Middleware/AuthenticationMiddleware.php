<?php
/**
 * This file is part of SaQle framework.
 * 
 * (c) 2018 SaQle
 * 
 * For the full copyright and license information, please view the LICENSE file
 * that was ditributed with the source code
 * */

/**
 * The auth middleware injects the session user into the request
 * 
 * @pacakge SaQle
 * @author  Wycliffe Omondi Otieno <wycliffomondiotieno@gmail.com>
 * */
namespace SaQle\Auth\Middleware;

use SaQle\Http\Message\Message;
use SaQle\Middleware\Interfaces\{
     InboundMiddlewareInterface,
     Pipeable
};
use SaQle\Auth\Services\AuthenticationService;
use SaQle\Core\Services\IService;

class AuthenticationMiddleware implements InboundMiddlewareInterface {
     
     private IService $auth_service;

     public function __construct(){ 
         /**
          * The auth_service must be resolved this way. If you provide
          * the auth_service as a constructor parameter, you end up with 
          * a ProxyService class instead
          * */
         $this->auth_service = resolve(AuthenticationService::class);
     }

     public function inbound(Pipeable $request, ...$args) : Message {
         
         $user = $this->auth_service->resolve_user();
 
         if($user){
             $request->session()->set('user', $user);
         }

         return Message::ok();
     }
}
