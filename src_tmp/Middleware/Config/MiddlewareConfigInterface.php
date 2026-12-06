<?php

namespace SaQle\Middleware\Config;

interface MiddlewareConfigInterface {
     public function global(): array;

     public function web(): array;

     public function api(): array;

     public function route() : array;
}