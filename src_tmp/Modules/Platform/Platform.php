<?php

namespace SaQle\Modules\Platform;

use SaQle\Core\Modules\AdminModule;
use SaQle\Core\Modules\Config\ModuleConfig;
use SaQle\Core\Support\Db;

class Platform extends AdminModule {

     protected function schema_models() : array {
         $schema_class = Db::get_system_schema();

         if(!$schema_class){
             return [];
         }

         $schema = new $schema_class();

         return $schema->get_defined_models();
     }

     public function configure(ModuleConfig $config) : void {

         $config->routes()->prefix("/saqle")->name("saqle");
     }
}