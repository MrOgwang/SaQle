<?php

namespace SaQle\Middleware\Config;

abstract class AbstractMiddlewareConfig implements MiddlewareConfigInterface {

     protected function http(string $alias, string $class) : HttpMiddlewareDefinition {
         return new HttpMiddlewareDefinition($alias, $class);
     }  

     protected function console(string $alias, string $class) : ConsoleMiddlewareDefinition {
         return new ConsoleMiddlewareDefinition($alias, $class);
     }

}