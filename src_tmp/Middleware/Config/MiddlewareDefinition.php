<?php

namespace SaQle\Middleware\Config;

final class MiddlewareDefinition {
     public function __construct(
         public readonly string $alias,
         public readonly string $class,
         public bool $enabled = true
     ) {}

     public function disabled(): self {
         $this->enabled = false;

         return $this;
     }

     public function enabled(): self {
         $this->enabled = true;

         return $this;
     }
}