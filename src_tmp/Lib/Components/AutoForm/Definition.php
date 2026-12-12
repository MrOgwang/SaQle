<?php
namespace SaQle\Lib\Components\AutoForm;

use SaQle\Core\Components\Abstracts\AbstractDefinition;
use SaQle\Core\Ui\Forms\{
     FormMode, 
     FormContext,
     Form
};
use SaQle\Routing\Resources\ResourceRouteUtils;
use SaQle\Core\Registries\ModelRegistry;
use RuntimeException;

final class Definition extends AbstractDefinition {

	 use ResourceRouteUtils;

	 private function construct_form(string $bind, string $mode){

	 	 $bind_parts = explode(":", $bind);

	 	 if(count($bind_parts) !== 2){
	 	 	 throw new RuntimeException("Invalid bind property value!");
	 	 }

	 	 $model_name = $bind_parts[0];
	 	 $model = ModelRegistry::get_model_class($model_name);

	 	 if(!$model){
	 	 	 throw new RuntimeException("The model [{$model}] bound to form not found!");
	 	 }

	 	 $form = $this->create_auto_form(
	 	 	 FormMode::from_string($mode, FormMode::CREATE), 
	 	 	 $this->props['name'] ?? null
	 	 );

	 	 $form->context(FormContext::make(), request());

	 	 return $form;

	 }

     protected function initialize(array $props = []) : void {

         parent::initialize($props);

         $bind = $this->props()->get('bind', null);
         $mode = $this->props()->get('mode', "create");

         $form = null;

         if($bind !== null){

             //translate the bind prop into a Form object
             $form = $this->construct_form($bind, $mode);

         }
         /**
          * There should be a form prop provided here,
          * if not, provision a default one
          * */
         else{

             $form = $this->props()->get('form', null);

             if(!$form || !$form instanceof Form){

             	 $form = new Form(name: "", model_class: "", form_fields: []);

             }
         }

         $this->context()->props()->set('form', $form);
     } 
}