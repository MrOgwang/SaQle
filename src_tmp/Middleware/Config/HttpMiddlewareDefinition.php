<?php

namespace SaQle\Middleware\Config;

final class HttpMiddlewareDefinition extends MiddlewareDefinition {
     public function __construct(
         //middleware aliase
         string $alias,

         //middleware class name
         string $class,

         //whether middleware is to execute or not
         bool $enabled = true,

         //execute for web, api or all requests
         public string $channel = "all",

         //whether middleware is route/command specific or not
         bool $local = false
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