<?php
namespace SaQle\Lib\Components\AutoForm;

use SaQle\Core\Components\Abstracts\AbstractDefinition;
use SaQle\Core\Ui\Forms\{
	 FormUtils,
     FormContext,
     Form
};
use SaQle\Core\Components\Config\{
    DependencyConfig,
    TemplateConfig,
    ThemeConfig,
    RoutesConfig
};
use RuntimeException;

final class Definition extends AbstractDefinition {

     protected function initialize(array $props = []) : void {

         parent::initialize($props);

         $bind   = $this->props()->get('bind', null);
         $mode   = $this->props()->get('mode', "create");
         $object = $this->props()->get('object', null); //if editing, the model object being edited
         $form   = null;
         $pk     = null;

         if($bind !== null){

             //convert the bind prop into a Form object

         	 [$model, $form_name] = FormUtils::translate_bind($bind);

         	 $form = FormUtils::create_bound_form($model, $form_name, $mode);

         	 if(!$form){
                 throw new RuntimeException("The form [{$form_name}] doesn't exist on the model [{$model}]!");
             }

             $form->context(FormContext::make($object), request());

             $pk = $model::get_pk_name();

         }else{

         	 /**
         	  * If no binding exists, find a form property that
         	  * should be a ready made form object. If not, create a 
         	  * default one.
         	  * */
             $form = $this->props()->get('form', null);

             if($form && $form instanceof Form){
             	 $model = $form->get_model();

             	 $pk = $model::get_pk_name();
             }else{
             	 $form = new Form(name: "", model_class: "", form_fields: []);
             }
         }

         $this->props()->set('form', $form);
         $this->props()->set('pk', $pk);
         $this->props()->set('bind', $bind);
     } 
}

