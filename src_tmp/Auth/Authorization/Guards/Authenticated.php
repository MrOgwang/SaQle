<?php

namespace SaQle\Auth\Authorization\Guards;

use SaQle\Auth\Authorization\Guard;
use SaQle\Auth\Identity\User\Interfaces\UserInterface;
use SaQle\Http\Request\Request;
use SaQle\Auth\Exceptions\AuthorizationException;

class Authenticated extends Guard {
	 public function interceptable() : bool {
	 	 return false;
	 }

     public function check(?UserInterface $user = null, ...$args) : bool {
     	 return $user ? true : false;
     }

     public function onfail(Request $request) : never {
     	 if($request->is_web_request()){
             redirect(route('saqle.login.form'));
         }

         throw new AuthenticationException('Platform user not authenticated!');
     }
}