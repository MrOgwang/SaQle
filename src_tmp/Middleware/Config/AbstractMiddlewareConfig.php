<?php

namespace SaQle\Middleware\Config;

abstract class AbstractMiddlewareConfig implements MiddlewareConfigInterface {
     protected function add(
         string $alias,
         string $class,
         bool   $enabled = true
     ) : MiddlewareDefinition {
         return new MiddlewareDefinition($alias, $class, $enabled);
     }
}