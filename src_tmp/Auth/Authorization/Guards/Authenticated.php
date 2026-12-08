<?php

namespace SaQle\Auth\Authorization\Guards;

use SaQle\Auth\Interfaces\GuardInterface;
use SaQle\Auth\Identity\User\Interfaces\UserInterface;
use SaQle\Http\Request\Request;
use SaQle\Auth\Exceptions\AuthorizationException;

class Authenticated implements GuardInterface {
	 public function bypassable() : bool {
	 	 return false;
	 }

     public function passes(?UserInterface $user = null) : bool {
     	 return $user ? true : false;
     }

     public function onfail(Request $ request) : void {
     	 if($request->is_web_request()){
             redirect(route('saqle.login.form'));
         }

         throw new AuthenticationException('Platform user not authenticated!');
     }
}