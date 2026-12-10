<?php

namespace SaQle\Modules\Admin;

use SaQle\Core\Modules\AdminModule;
use SaQle\Core\Modules\Config\ModuleConfig;
use SaQle\Core\Support\Db;

class Admin extends AdminModule {

     protected function schema_models() : array {
         $models = [];

         $db_schemas = Db::get_developer_schemas();

         foreach($db_schemas as $schema_name => $schema_config){

             $schema_class = $schema_config['schema'];

             $models = array_merge($models, new $schema_class()->get_defined_models());
         }

         return $models;
     }

     public function configure(ModuleConfig $config) : void {

         $config->routes()
         ->prefix(config('app.default_admin.routes.prefix', "/_admin"))
         ->name(config('app.default_admin.routes.name_prefix', "admin"));
     }
}