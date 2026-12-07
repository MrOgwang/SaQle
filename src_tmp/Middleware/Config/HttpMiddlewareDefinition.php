<?php

namespace SaQle\Middleware\Config;

final class HttpMiddlewareDefinition extends MiddlewareDefinition {
     public function __construct(
         //middleware aliase
         public readonly string $alias,

         //middleware class name
         public readonly string $class,

         //whether middleware is to execute or not
         public bool $enabled = true,

         //execute for web, api or all requests
         public bool $channel = "all",

         //whether middleware is route/command specific or not
         public bool $local = false
     ){
         parent::__construct($alias, $class, $enabled, $local);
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