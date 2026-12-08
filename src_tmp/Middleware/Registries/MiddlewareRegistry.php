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

     //http middleware definitions
     protected array $http = [];

     //console middleware definitions
     protected array $console = [];

     public function http(){

     }

     public function console(){

     }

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

     public function get(string $type, Pipeable $pipeable) : array {
         return match($type){
             'http' => $this->get_http_middleware(),
             'console' => $this->get_console_middleware()
         };
     }

     private function get_middleware(array $collection, Pipeable $pipeable){

         $shortlisted = [];

         $local = $pipeable->middleware();

         foreach($collection as $def){
             
             //global middleware makes it
             if($def->local === false){
                 $shortlisted[] = $def;
                 continue;
             }

             /**
              * Local middleware must be assigned explcitly
              * to the route or command to make it.
              * */
             if(in_array($def->alias, $local)){
                 $shortlisted[] = $def;
                 continue;
             }

         }

         return $shortlisted;
     }

     private function get_http_middleware(Pipeable $pipeable) : array {

         $shortlisted = $this->get_middleware($this->http, $pipeable);

         //filter further by channel
         $channel = $pipeable->scope();

         return array_filter($shortlisted, function($m) use ($channel){
             return $m->channel === "all" || $m->channel === $channel;
         });
     }

     private function get_console_middleware(Pipeable $pipeable) : array {

         $shortlisted = $this->get_middleware($this->console, $pipeable);

         return $shortlisted;
     }
}
