<?php

namespace SaQle\Core\Modules\Config;

use SaQle\App\App;
use SaQle\Core\Modules\Module;
use RuntimeException;

final class ModuleConfig {
     public function __construct(
         private Module $module
     ){}

     public function routes(): ModuleRouteConfig {
         return new ModuleRouteConfig($this->module);
     }
}