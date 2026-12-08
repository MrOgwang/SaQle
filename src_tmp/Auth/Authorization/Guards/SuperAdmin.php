<?php

namespace SaQle\Auth\Authorization\Guards;

use SaQle\Auth\Interfaces\GuardInterface;
use SaQle\Auth\Exceptions\AuthorizationException;
use SaQle\Auth\Services\AuthenticationService;
use SaQle\Auth\Identity\User\Interfaces\UserInterface;
use SaQle\Http\Request\Request;

class SuperAdmin implements GuardInterface {
	 public function bypassable() : bool {
	 	 return true;
	 }

     public function passes(?UserInterface $user = null) : bool {
     	 return $user->is_super_admin === 1 ? true : false;
     }

     public function onfail(Request $request) : void {
     	 if($request->is_web_request()){
                     
             $auth_service = resolve(AuthenticationService::class);

             $auth_service->logout();

             redirect(route('saqle.login.form'));
         }

         throw new AuthorizationException('User not authorized to access this resource!');
     }
}