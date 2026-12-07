<?php

namespace SaQle\Middleware\Config;

final class MiddlewareDefinition {
     public function __construct(
         //middleware aliase
         public readonly string $alias,

         //middleware class name
         public readonly string $class,

         //whether middleware is to execute or not
         public bool $enabled = true,

         //execute for web, api or all requests
         public bool $channel = "all"
     ){}

     public function disabled(): self {
         $this->enabled = false;

         return $this;
     }

     public function enabled(): self {
         $this->enabled = true;

         return $this;
     }

     public function web() : self {
         $this->channel = "web";

         return $this;
     }

     public function api() : self {
         $this->channel = "api";

         return $this;
     }
}