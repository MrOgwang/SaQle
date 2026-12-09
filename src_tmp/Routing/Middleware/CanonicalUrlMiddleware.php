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
 * This middleware ensures canonical url formats
 * 
 * @pacakge SaQle
 * @author  Wycliffe Omondi Otieno <wycliffomondiotieno@gmail.com>
 * */
namespace SaQle\Routing\Middleware;

use SaQle\Middleware\Interfaces\{
     InboundMiddlewareInterface,
     Pipeable
};
use SaQle\Routing\Canonical\CanonicalUrlPolicy;
use SaQle\Http\Message\Message;

final class CanonicalUrlMiddleware implements InboundMiddlewareInterface {

     private CanonicalUrlPolicy $policy;

     public function __construct(){
         $this->policy = resolve(CanonicalUrlPolicy::class);
     }

     public function inbound(Pipeable $request, ...$args) : Message {

         if($request->is_unsafe()){
             return Message::ok();
         }

         $redirect = $this->policy->canonicalize($request);
         if(!$redirect){
             return Message::ok();
         }

         return Message::redirect($redirect->location)->permanently();
     }
}
