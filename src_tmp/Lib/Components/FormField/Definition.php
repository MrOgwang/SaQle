<?php

namespace SaQle\Lib\Components\FormField;

use SaQle\Core\Components\Abstracts\AbstractDefinition;
use SaQle\Http\Request\Request;
use SaQle\Core\Registries\ModelRegistry;
use SaQle\Core\Ui\Forms\{
     FormField as FormFieldContainer,
     FormFieldsCompiler
};
use SaQle\Core\Components\Config\{
    DependencyConfig,
    TemplateConfig,
    ThemeConfig,
    RoutesConfig
};
use RuntimeException;

final class Definition extends AbstractDefinition {

     private function construct_field(string $field_key){

         $field_key_parts = explode(":", $field_key);

         if(count($field_key_parts) < 2 || count($field_key_parts) > 3){
             throw new RuntimeException("Invalid bind attribute value!");
         }

         [$model_key, $field_name, $form_name] = array_pad($field_key_parts, 3, 'default_form');

         $model_class = ModelRegistry::get_model_class($model_key);

         if(!$model_class){
             throw new RuntimeException("Invalid bind attribute value. The model: [{$model_key}] does not exist!");
         }

         $form_def = $model_class::get_forms_definition();

         $form = $form_def->forms[$form_name] ?? null;

         if(!$form){
             throw new RuntimeException("Invalid bind attribute value. The form: [{$form_name}] does not exist!");
         }

         $field = $form->field($field_name);

         if(!$field){
             throw new RuntimeException("Invalid bind attribute value. The field: [{$field_name}] does not exist!");
         }

         return $field;
     }

     protected function initialize(array $props = []) : void { 

         parent::initialize($props);

         $bind = $this->props()->get('bind', null);

         $field = null;

         if($bind !== null){

             //translate the bind prop into a FormField value
             $field = $this->construct_field($bind);

             $field->value($field->default);
         }
         /**
          * There should be a field prop provided here,
          * if not, provision a default one
          * */
         else{

             $field = $this->props()->get('field', null);

             if(!$field || !$field instanceof FormFieldContainer){

                 $field = new FormFieldContainer([
                     'id'          => '',
                     'label'       => '',
                     'name'        => '',
                     'helper_text' => '',
                     'value'       => '',
                     'errors'      => [],
                     'required'    => false,
                     'type'        => 'text',
                     'placeholder' => "",
                 ]);
             }
         }

         if(!$field){
             throw new RuntimeException("Could not resolve field component!");
         }

         $this->props()->remove(['bind', 'field']);

         /**
          * Override default field attributes with values
          * passed via props
          * */
         foreach($this->props()->get_all() as $k => $v){
             $field->$k($v);
         }

         $this->props()->set('field', $field);
     }

     private function make_file_name(string $type) : string {

         $file_name = ucwords(str_replace(['_', '-'], " ", $type));

         $file_name = str_replace(" ", "", $file_name);

         return $file_name;
     } 

     public function template(TemplateConfig $config, Request $request) {

         $field = $this->props()->get_or_fail('field');

         $name = match($field->type){
             'datetime-local' => 'DateTimeLocal',
             'textarea'       => 'TextArea',
             default          =>  $this->make_file_name($field->type)
         };
         
         $path = path_join([ 
             $this->path('Templates'),
             $name,
             "Template.".config('app.component.template_ext')
         ]);

         if(file_exists($path)){
             $config->template($name)->replace_main();
         }
     }
}