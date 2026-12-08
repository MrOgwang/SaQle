<?php

namespace SaQle\Auth\Interfaces;

interface GuardInterface {
     public function bypassable() : bool;

     public function passes() : bool;

     public function onfail() : void;
}