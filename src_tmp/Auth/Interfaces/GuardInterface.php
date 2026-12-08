<?php

namespace SaQle\Auth\Interfaces;

use SaQle\Auth\Identity\User\Interfaces\UserInterface;
use SaQle\Http\Request\Request;

interface GuardInterface {
     public function interceptable(): bool;

     public function check(?UserInterface $user = null, ...$args) : bool;

     public function onfail(Request $request): never;
}