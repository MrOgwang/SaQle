<?php

namespace SaQle\Middleware\Config;

use SaQle\Middleware\Interfaces\MiddlewareDefinitionInterface;

class MiddlewareDefinition implements MiddlewareDefinitionInterface {

     public array $args = [];

     public function __construct(
         //middleware aliase
         public readonly string $alias,

         //middleware class name
         public readonly string $class,

         //whether middleware is to execute or not
         public bool $enabled = true,

         //whether middleware is route/command specific or not
         public bool $local = false
     ){}

     public function disabled(): self {
         $this->enabled = false;

         return $this;
     }

     public function enabled(): self {
         $this->enabled = true;

         return $this;
     }

     public function global() : self {
         $this->local = false;

         return $this;
     }

     public function local() : self {
         $this->local = true;

         return $this;
     }

     public function args(array $args) {
         $this->args = $args;

         return $this;
     }
}