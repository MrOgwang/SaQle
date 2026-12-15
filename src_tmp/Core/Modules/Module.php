<?php

namespace SaQle\Core\Modules;

use SaQle\App\App;
use SaQle\Core\Services\Container\Container;
use SaQle\Core\Registries\ModelRegistry;
use SaQle\Core\Modules\Config\ModuleConfig;
use ReflectionClass;

abstract class Module {

     final static public function static_path(?string $append = null): string {

         $dir = dirname((new ReflectionClass(static::class))->getFileName());

         if(!$append){
             return $dir;
         }

         return path_join([$dir, $append]);
     }

     final public function path(?string $append = null): string {

         $dir = dirname((new ReflectionClass($this))->getFileName());

         if(!$append){
             return $dir;
         }

         return path_join([$dir, $append]);
     }

     /**
      * Bind module services to the container
      * */
     public function register(Container $container): void {

     }

     /**
      * Configure your module
      * */
     public function configure(ModuleConfig $config) : void {

     }

     /**
      * Runtime initialization after the application has been built.
      * */
     public function boot(App $app): void {

     }

     /**
     * Optional module metadata.
     */
     public function manifest(): ModuleManifest {
         return new ModuleManifest(
             name: strtolower((new ReflectionClass(static::class))->getShortName()),
             class: static::class,
             description: "Base module class",
             version: '1.0.0',
             author: "SaQle",
             homepage: "",
             priority: 1
         );
     }

     //util methods
     static public function get_models(bool $with_seeders = false) : array {

         $models = ModelRegistry::get_module_models(get_called_class());

         if(!$with_seeders){
             return $models;
         }

         $models_and_seeders = [];

         foreach($models as $qualified_class){

             $class = basename(str_replace('\\', '/', $qualified_class));

             $seeder_file = self::static_path("/Data/Seeders/".$class.".php");

             $models_and_seeders[$qualified_class] = $seeder_file;
         }

         return $models_and_seeders;
     }

     static public function get_models_except(array $exclude = [], bool $with_seeders = false) : array {

         $models = self::get_models($with_seeders);

         if(!$with_seeders){
             return array_diff($models, $exclude);
         }

         $models_and_seeders = [];

         foreach($models as $qualified_class => $seeder_file){
             if(!in_array($qualified_class, $exclude)){
                 $models_and_seeders[$qualified_class] = $seeder_file;
             }
         }
         
         return $models_and_seeders;
     }
}