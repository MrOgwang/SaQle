<?php

namespace SaQle\Middleware\Config;

interface MiddlewareConfigInterface {

     /**
      * These are middleware executed for all routes or commands,
      * with web/api being specific channels for http middleware.
      * */
     public function global(): array;

     /**
      * These are route/command specific middleware.
      * */
     public function local(): array;

     /**
      * Convenient middleware groupings that can
      * be assigned collectively
      * */
     public function groups() : array;
}