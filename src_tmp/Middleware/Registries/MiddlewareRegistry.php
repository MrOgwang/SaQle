<?php
namespace SaQle\Middleware\Registries;

use SaQle\Middleware\Config\AbstractMiddlewareConfig;

use SaQle\Http\Request\{
     Request,
     RequestScope
};
use SaQle\Middleware\Interfaces\{
     Pipeable,
     MiddlewareDefinitionInterface,
     InboundMiddlewareInterface,
     OutboundMiddlewareInterface
};
use SaQle\Middleware\Config\{
     HttpMiddlewareDefinition,
     ConsoleMiddlewareDefinition
};
use InvalidArgumentException;

final class MiddlewareRegistry {

     //http middleware definitions
     protected array $http = [];

     //console middleware definitions
     protected array $console = [];

     //custom middleware groups
     protected array $groups = [];

     //specific route arguments
     protected array $route_args = [];

     public function http(string $alias, string $class) : HttpMiddlewareDefinition {
         return $this->add(new HttpMiddlewareDefinition($alias, $class));
     }

     public function console(string $alias, string $class) : ConsoleMiddlewareDefinition {
         return $this->add(new ConsoleMiddlewareDefinition($alias, $class));
     }

     public function add(MiddlewareDefinitionInterface $middleware) {
         if($middleware instanceof HttpMiddlewareDefinition){
             $this->http[$middleware->alias] = $middleware;
         }elseif($middleware instanceof ConsoleMiddlewareDefinition) {
             $this->console[$middleware->alias] = $middleware;
         }else{
             throw new InvalidArgumentException('Unsupported middleware definition.');
         }

         return $middleware;
     }

     public function from_config(?AbstractMiddlewareConfig $config = null) {
         if(!$config){
             return;
         }

         foreach($config->global() as $gdef){
             $gdef->global();
             $this->add($gdef);
         }

         foreach($config->local() as $ldef){
             $ldef->local();
             $this->add($ldef);
         }
         
         $this->groups = $config->groups();

         $this->route_args = $config->route_args();
     }

     public function get(string $type, Pipeable $pipeable) : array {
         return match($type){
             'http' => $this->get_http_middleware($pipeable),
             'console' => $this->get_console_middleware($pipeable)
         };
     }

     private function expand_local(array $local, array $collection) : array {

         /**
          * if there are specific route args for this request
          * in configuration, now is the time to unwrap them.
          * */
         $middleware_args = [];

         foreach($this->route_args as $route_name => $margs){
             if(is_route($route_name)){

                 $middleware_args = $margs;
                 break;
             }
         }

         /**
          * Local middleware may contain both middleware alias names and group names,
          * expand to have only middleware aliase names.
          * */
         $expanded_local = [];

         foreach($local as $name){

             if(array_key_exists($name, $collection) && array_key_exists($name, $this->groups)){
                 throw new InvalidArgumentException("Duplicate alias [{$name}] found in middleware configuration!");
             }

             if(array_key_exists($name, $collection)){

                 $args = array_key_exists($name, $middleware_args) ? $middleware_args[$name] : [];
                 $expanded_local[$name] = $args;

                 continue;
             }

             if(array_key_exists($name, $this->groups)){

                 $members = $this->groups[$name] ?? [];

                 foreach($members as $m => $def){

                     if(is_int($m) && is_string($def)){

                         $args = array_key_exists($def, $middleware_args) ? $middleware_args[$def] : [];
                         $expanded_local[$def] = $args;

                     }elseif(is_string($m) && is_array($def)){

                         $args = array_key_exists($m, $middleware_args) ? $middleware_args[$m] : $def;
                         $expanded_local[$m] = $args;

                     }else{
                         throw new InvalidArgumentException('Invalid middleware group configuration.');
                     }
                 }

                 continue;
             }

             throw new InvalidArgumentException('Invalid middleware group definition.');
         }

         return $expanded_local;
     }

     private function get_middleware(array $collection, Pipeable $pipeable){

         $shortlisted = [];

         $local = $this->expand_local($pipeable->middleware(), $collection);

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
             if(array_key_exists($def->alias, $local)){

                 $args = $local[$def->alias];

                 if($args){
                     $def->args($args);
                 }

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
