<?php
namespace SaQle\Middleware\Registries;

use SaQle\Middleware\Config\AbstractMiddlewareConfig;

use SaQle\Http\Request\{
     Request,
     RequestScope
};
use SaQle\Middleware\Interfaces\Pipeable;
use SaQle\Middleware\Interfaces\{
     InboundMiddlewareInterface,
     OutboundMiddlewareInterface
};

final class MiddlewareRegistry {

     protected array $http = [];

     protected array $console = [];

     public function register(?AbstractMiddlewareConfig $config = null) {
         if(!$config){
             return;
         }

         $global = $config->global();
         $local  = $config->local();

         foreach($global['http'] as $http_middleware){
             $http_middleware->global();

             $this->http[] = $http_middleware;
         }

         foreach($global['console'] as $console_middleware){
             $console_middleware->global();

             $this->console[] = $console_middleware;
         }

         foreach($local['http'] as $http_middleware){
             $http_middleware->local();

             $this->http[] = $http_middleware;
         }

         foreach($local['console'] as $console_middleware){
             $console_middleware->local();

             $this->console[] = $console_middleware;
         }

     }

     abstract protected function filter_middleware(array $stack, Pipeable $pipeable) : array;

     protected function get_before(Pipeable $pipeable) : array {
         return $this->filter_middleware($this->before_stack, $pipeable);
     }

     protected function get_after(Pipeable $pipeable) : array {
         return $this->filter_middleware($this->after_stack, $pipeable);
     }

     public function get(string $phase, Pipeable $pipeable) : array {
         if($phase === 'before'){
             return $this->get_before($pipeable);
         }

         return $this->get_after($pipeable);
     }
}
