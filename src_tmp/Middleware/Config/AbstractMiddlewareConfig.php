<?php

namespace SaQle\Middleware\Config;

abstract class AbstractMiddlewareConfig implements MiddlewareConfigInterface {

     protected function add(string $alias, string $class) : MiddlewareDefinition {
         return new MiddlewareDefinition($alias, $class);
     }

}