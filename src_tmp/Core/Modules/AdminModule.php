<?php

namespace SaQle\Core\Modules;

use SaQle\Admin\Navigation\NavigationBuilder;
use SaQle\Admin\Resources\ResourceRegistry;
use SaQle\Core\Ui\Utils\Label;
use SaQle\Admin\Resources\ResourceDefinition;

abstract class AdminModule extends Module {

	 protected array $models = []; 

	 public function __construct(){
	 	 $this->models = $this->schema_models();
	 }

	 abstract protected function schema_models() : array;

	 public function navigation(NavigationBuilder $nav) : void {

	 	 $prefix = $nav->get_group() === "platform" ? "saqle" : trim(config('app.default_admin.routes.name_prefix', "admin"));

	 	 $nav->groups->add(name: 'resources', label: 'Resources', icon: '');

         $nav->links->add(name: 'overview', label: 'Overview', route: $prefix.".overview", icon: 'grid-2x2', group: 'resources');

         foreach($this->models as $table => $model){

             $nav->links->add(
                 name:   strtolower($table),
                 label:  Label::make($table),
                 route:  implode(".", [$prefix, $table, "list"]),
                 icon:  'boxes',
                 group: 'resources'
             );

         }
	 }

	 public function resources(ResourceRegistry $res) : void {

	 	 foreach($this->models as $table => $model){

             $definition = new ResourceDefinition($model);

             $definition->list()->component("saqle.lib.resourcelist");

             $definition->show()->component("saqle.lib.resourceview");

             $definition->create()->component("saqle.lib.resourcecreate");

             $definition->edit()->component("saqle.lib.resourceedit");

             $definition->delete()->component("saqle.lib.resourcedelete");

             $res->add($definition);
         }
	 	 
	 }

}