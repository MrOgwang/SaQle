<?php
declare(strict_types=1);

namespace SaQle\Core\Ui\Forms;

use SaQle\Core\Registries\ModelRegistry;
use RuntimeException;

final class FormUtils {

     static public function create_bound_form(string $model, ?string $form_name = null, ?string $mode = null) : ?Form {

         $form_name = $form_name ?? "default_form";
         $mode = $mode ?? "create";

         $form_def = $model::get_forms_definition();

         $form = $form_def->forms[$form_name] ?? null;

         if($form){
             $form = match($mode){
                 'create' => $form->for_create(),
                 'update' => $form->for_update(),
                 default  => $form
             };
         }

         return $form;
     }

     /**
      * Given a form binding string, example: app.auth.user:default_form,
      * return the fully namespaced model name and the name of the form.
      * 
      * @param string $bind - comes in the form app.auth.user:default_form or app.auth.user
      * */
     static public function translate_bind(string $bind) : array {
         
         $bind_parts = explode(":", $bind);

         if(count($bind_parts) > 2){
             throw new RuntimeException("Invalid bind property value!");
         }

         $model_name = $bind_parts[0];
         $model = ModelRegistry::get_model_class($model_name);

         if(!$model){
             throw new RuntimeException("The model [{$model}] bound to form not found!");
         }

         $form_name = $bind_parts[1] ?? "default_form";

         return [$model, $form_name];
     }

     public static function make_from_bind(string $bind, ?string $mode = null) : ?Form {

         [$model, $form_name] = FormUtils::translate_bind($bind);

         return FormUtils::create_bound_form($model, $form_name, $mode);

     }

}