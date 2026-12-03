<?php

namespace SaQle\Auth\Interfaces;

interface GuardInterface {

     public function passes() : bool;

     public function on_fail() : void;
}