<?php

namespace SaQle\Auth\Authorization;

use Closure;

final class GuardManager {
     public function add(string $name, string $class): void {
         Authorization::add($name, $class);
     }
}
