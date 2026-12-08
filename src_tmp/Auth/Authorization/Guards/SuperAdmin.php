<?php

namespace SaQle\Auth\Authorization\Guards;

use SaQle\Auth\Authorization\Guard;
use SaQle\Auth\Exceptions\AuthorizationException;
use SaQle\Auth\Services\AuthenticationService;
use SaQle\Auth\Identity\User\Interfaces\UserInterface;
use SaQle\Http\Request\Request;

class SuperAdmin extends Guard {
	 public function interceptable() : bool {
	 	 return true;
	 }

     public function check(?UserInterface $user = null, ...$args) : bool {
     	 return $user->is_super_admin === 1 ? true : false;
     }

     public function onfail(Request $request) : never {
     	 if($request->is_web_request()){
                     
             $auth_service = resolve(AuthenticationService::class);

             $auth_service->logout();

             redirect(route('saqle.login.form'));
         }

         throw new AuthorizationException('User not authorized to access this resource!');
     }
}