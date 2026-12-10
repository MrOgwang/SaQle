<?php

namespace SaQle\Core\Modules;

use SaQle\App\App;
use InvalidArgumentException;
use SaQle\Core\Modules\Config\ModuleConfig;
use SaQle\Modules\Platform\Platform as PlatformModule;
use SaQle\Modules\Admin\Admin as AdminModule;
use SaQle\Admin\Platform;
use SaQle\Admin\Admin;

final class ModuleManager {

     private array $modules = [];

     public function __construct(
         private App $app
     ){}

     public function load(array $module_classes): void {

         foreach($module_classes as $class){

             $module = new $class();

             if(!$module instanceof Module){
                 throw new InvalidArgumentException("{$class} must extend ".Module::class);
             }

             $this->modules[$class] = $module;
         }
     }

     public function register() : void {
         foreach($this->modules as $class => $instance){
             $instance->register($this->app->container);
         } 
     }

     public function configure() : void {
         foreach($this->modules as $class => $instance){

             $config = new ModuleConfig($instance);

             $instance->configure($config);

             if($instance instanceof PlatformModule){
                 $instance->navigation(Platform::navigation());
                 $instance->resources(Platform::resources());
             }elseif($instance instanceof AdminModule){
                 $instance->navigation(Admin::navigation());
                 $instance->resources(Admin::resources());
             }
         }
     }

     public function boot(): void {
         foreach($this->modules as $class => $instance){
             $instance->boot($this->app);
         }
     }

     public function all(): array {
         return $this->modules;
     }
}