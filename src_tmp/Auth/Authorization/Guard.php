<?php

namespace SaQle\Auth\Authorization;

use SaQle\Auth\Interfaces\GuardInterface;
use SaQle\Auth\Identity\User\Interfaces\UserInterface;
use SaQle\Http\Request\Request;

abstract class Guard implements GuardInterface {

	 public function interceptable() : bool {
         return true;
     }

     abstract public function check(?UserInterface $user = null, ...$args) : bool;

     abstract public function onfail(Request $request) : never;
}