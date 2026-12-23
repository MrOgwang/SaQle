<?php

namespace SaQle\Core\Ui\Forms;

use SaQle\Core\Assert\Assert;
use SaQle\Orm\Entities\Model\Schema\Model;
use SaQle\Core\Ui\Forms\FormBlueprint;
use SaQle\Core\Ui\Utils\Label;
use SaQle\Orm\Entities\Field\Types\{
     OneToOne, 
     OneToMany, 
     ManyToMany, 
     VirtualField, 
     Pk,
     ImageField
};
use SaQle\Orm\Entities\Field\Types\Base\RelationField;
use SaQle\Core\Support\RequestContract;
use SaQle\Core\Registries\ModelRegistry;
use RuntimeException;

final class FormFieldsCompiler {

     private static function skip_field(object $field): bool{
         return 
         $field instanceof VirtualField || 
         $field instanceof Pk || 
         $field instanceof ManyToMany || 
         $field instanceof OneToMany ||
         $field->get_compute() !== null;
     }

     private static function get_field_classes(array $attrs) : string {

         $classes = [];

         switch($attrs['type']){
             case "select":

                 $classes[] = 'auto_form_select';

                 if(array_key_exists("is_relation", $attrs)){
                     $classes[] = 'opts_deferred';
                 }
             break;
             default:
             break;
         };

         return implode(" ", $classes);
     }

     private static function get_field_data(array $attrs) : array {

         $data = [
             'field' => $attrs['name'],
             'model' => $attrs['model']
         ];

         return $data;
     }

     public static function compile(string $model_class, bool $include_audit = false) : array {

         if(is_a($model_class, Model::class, true)){
             return self::compile_model($model_class, $include_audit);
         }elseif(is_a($model_class, RequestContract::class, true)){
             return self::compile_contract($model_class);
         }

     }

     private static function compile_contract(string $contract_class) : array {

         $contract = new $contract_class();

         $contract_fields = $contract->get_fields();

         $fields = [];

         foreach($contract_fields as $field){

             $name = $field->get_name();

             $field_attrs = array_filter($field->get_form_field_attrs(), fn($v) => $v !== null);

             if(!$field_attrs){
                 continue;
             }
             
             $field_attrs['id'] = $field_attrs['name'];
             $field_attrs['label'] = Label::make($field_attrs['name']);
             $field_attrs['helper_text'] = $field_attrs['description'] ?? '';
             $field_attrs['value'] = '';
             $field_attrs['errors'] = [];

             $ui_type = $field instanceof ImageField ? 'image' : 'normal';

             $source = null;
             if($field instanceof OneToOne){
                 $source = [
                     'model'         => $model_class,
                     'related_model' => $field->get_related_model()
                 ];

                 $field_attrs['choices'] = [];
                 $field_attrs['type'] = "select";
             }
                 
             $form_field = new FormField($field_attrs, $ui_type);
             $form_field->class(self::get_field_classes($field_attrs));
             $form_field->data(self::get_field_data($field_attrs));
             $form_field->source($source);

             $fields[$name] = $form_field;
         }

         return $fields;
     }

     private static function compile_model(string $model_class, bool $include_audit = false) : array {

         $model = $model_class::make();

         $model_fields = $model->table->get_clean_fields();

         $defined_field_names = $model->table->get_defined_field_names();

         $audit_field_names = $model->table->get_audit_field_names();

         $whitelisted_field_names = $defined_field_names;
         
         if($include_audit){
             $whitelisted_field_names = array_merge($whitelisted_field_names, $audit_field_names);
         }

         $pk_name = $model->get_pk_name();
 
         $fields = [];

         foreach($model_fields as $field){

             $name = $field->get_name();

             if(self::skip_field($field) || !in_array($name, $whitelisted_field_names) || $name === $pk_name){
                 continue;
             }
             
             $field_attrs = array_filter($field->get_form_field_attrs(), fn($v) => $v !== null);

             if(!$field_attrs){
                 continue;
             }
             
             $field_attrs['model'] = ModelRegistry::get_long_model_name($model_class);
             $field_attrs['id'] = $field_attrs['name'];
             $field_attrs['label'] = Label::make($field_attrs['name']);
             $field_attrs['helper_text'] = $field_attrs['description'] ?? '';
             $field_attrs['value'] = '';
             $field_attrs['errors'] = [];

             $ui_type = $field instanceof ImageField ? 'image' : 'normal';

             $source = null;
             if($field instanceof RelationField){
                 if($field instanceof OneToOne){
                     $source = [
                         'model'         => $model_class,
                         'related_model' => $field->get_related_model()
                     ];

                     $field_attrs['choices'] = [];
                     $field_attrs['type'] = "select";
                     $field_attrs['uigroup'] = in_array($name, $audit_field_names) ? 'meta' : 'general';
                     $field_attrs['is_relation'] = true;
                 }elseif($field instanceof OneToMany || $field instanceof ManyToMany){
                     $field_attrs['uigroup'] = 'relation';
                 }
             }else{
                 $field_attrs['uigroup'] = in_array($name, $audit_field_names) ? 'meta' : 'general';
             }

             $form_field = new FormField($field_attrs, $ui_type);
             $form_field->class(self::get_field_classes($field_attrs));
             $form_field->data(self::get_field_data($field_attrs));
             $form_field->source($source);
             $form_field->rules($field->get_validation_rules());

             $fields[$name] = $form_field;
         }

         return $fields;
     }
}
