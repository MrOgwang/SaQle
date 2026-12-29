<?php
declare(strict_types=1);

namespace SaQle\Core\Ui\Forms;

use SaQle\Http\Request\Request;
use SaQle\Core\Support\FieldValidator;
use RuntimeException;

final class Form {

     //form name as declared in the model
     private string $name;

     //form mode: create or update
     private ?string $mode = null;

     //the runtime context for form
     private ?FormContext $context = null;

     //form description
     private string $_description = "";

     //the class of the model associated with form
     private ?string $model_class = null;

     //whether to process form submission automatically
     private bool $wire = false;

     //all form fields. This to be used internally
     private array $fields_register = [];

     //final fields to be shown on form
     private array $fields = [];

     //decorated field instances belonging to this form
     private array $fields_instances = [];

     //custom save handler
     private array $save_handler = [];

     //custom update handler
     private array $update_handler = [];

     //form submission instance
     private ?FormSubmission $submission = null;

     public function __construct(string $name, string $model_class, array $form_fields){
         $this->name = $name;
         $this->model_class = $model_class;
         $this->fields_register = $form_fields;
     }

     //custom form modes
     public function for_create(){
         $this->mode = 'create';

         return $this;
     }

     public function for_update(){
         $this->mode = 'update';

         return $this;
     }

     public function is_for_create(){
         return $this->mode === 'create';
     }

     public function is_for_update(){
         return $this->mode === 'update';
     }

     public function get_mode(){
         return $this->mode;
     }

     //runtime context api
     public function context(FormContext $context, Request $request){

         $model_data = $context->model ? $context->model->get_data() : [];

         foreach($this->fields as $field){
             /**
              * Field value is prioritized in this manner:
              * 
              * 1. The value the user is currently actively editing takes top priority. This comes
              *    from the context input.
              * 2. If this is an edit form and the above is absent, the value that comes
              *    from the object being edited.
              * 3. If the above two are absent, the value that was originally set for this field. This may
              *    have been done in the form or model definition.
              * 4. If all the above are missing, the value becomes the default value that was
              *   specified in model definition
              * 
              * */
             if(is_array($context->input) && array_key_exists($field->name, $context->input)){
                 $value = $context->input[$field->name];
             }elseif(array_key_exists($field->name, $model_data)){
                 $value = $model_data[$field->name];
             }elseif($field->value !== null){
                 if(is_callable($field->value)){
                    $callback = $field->value;
                    $value = $callback($request);
                 }else{
                     $value = $field->value;
                 }
             }else{
                 $value = $field->default;
             }

             $field->value($value);

             if(is_array($context->errors) && array_key_exists($field->name, $context->errors)){
                 $field->errors($context->errors[$field->name]);
             }
             
         }

         $this->context = $context;

         return $this;
     }

     public function get_context(){
         return $this->context;
     }

     //form description
     public function description(string $desc){
         $this->_description = $desc;

         return $this;
     }

     public function get_description() : string {
         return $this->_description;
     }

     public function get_model() : string {
         return $this->model_class;
     }

     //form auto wiring
     public function auto_wire(){
         $this->wire = true;

         return $this;
     }

     public function should_auto_wire(){
         return $this->wire;
     }

     //fields to be filled
     public function get_fields(){
         return $this->fields;
     }

     public function remove_fields_register(){
         $this->fields_register = [];
     }

     private function initialize_fields() : void {

         if(!empty($this->fields_instances)){
             return;
         }

         foreach($this->fields_register as $field_name => $field){
             $this->fields_instances[$field_name] = $this->decorate_field($field);
         }
     }

     private function decorate_field(FormField $field) : FormField {
         $new_field = unserialize(serialize($field));

         $new_field->data('mode', $this->mode);
         $new_field->data('fname', $this->name);

         return $new_field;
     }

     public function fill_all(){

         $this->initialize_fields();

         $this->fields = $this->fields_instances;

         return $this;
     }

     public function fill(array $fields){

         $this->initialize_fields();

         $fillable_fields = [];

         foreach($fields as $field_name){
             if(isset($this->fields_instances[$field_name])){
                 $fillable_fields[$field_name] = $this->fields_instances[$field_name];
             }
         }

         $this->fields = $fillable_fields;

         return $this;
     }

     public function exclude(array $fields){

         $this->initialize_fields();

         $fillable_fields = [];

         foreach($this->fields_instances as $field_name => $field){
             if(!in_array($field_name, $fields, true)){
                 $fillable_fields[$field_name] = $field;
             }
         }

         $this->fields = $fillable_fields;

         return $this;
     }

     //customize form fields
     public function field(string $name){
         return $this->fields[$name] ?? null;
     }

     //add a form field to this form
     public function add(string $name, FormField $field) : static {

         $this->fields_register[$name] = $field;

         $this->fields_instances[$name] = $this->decorate_field($field);

         $this->fields[$name] = $this->fields_instances[$name];

         return $this;
     }

     //order the form fields according to the fields order provided
     public function order(array $field_order) : static {
         uksort($this->fields, function ($a, $b) use ($field_order) {
             $pos_a = array_search($a, $field_order, true);
             $pos_b = array_search($b, $field_order, true);

             $pos_a = $pos_a === false ? PHP_INT_MAX : $pos_a;
             $pos_b = $pos_b === false ? PHP_INT_MAX : $pos_b;

             return $pos_a <=> $pos_b;
         });

         return $this;
     }

     /**
      * Set a custom save handler for this form.
      * 
      * @param string $class - the class name
      * @param string $method - the save method on given class
      * */
     public function save_with(string $class, string $method) : static {

         if(!class_exists($class)){
             throw new RuntimeException("The save handler class [{$class}] does not exist!");
         }

         if(!method_exists($class, $method)){
             throw new RuntimeException("The save handler method [{$method}] not found in class [{$class}]!");
         }

         $this->save_handler = [$class, $method];

         return $this;
     }

     /**
      * Set a custom update handler for this form.
      * 
      * @param string $class - the class name
      * @param string $method - the save method on given class
      * */
     public function update_with(string $class, string $method) : static {

         if(!class_exists($class)){
             throw new RuntimeException("The update handler class [{$class}] does not exist!");
         }

         if(!method_exists($class, $method)){
             throw new RuntimeException("The update handler method [{$method}] not found in class [{$class}]!");
         }

         $this->update_handler = [$class, $method];

         return $this;
     }

     /**
      * Handle form submission
      * */
      public function submit(Request $request) : FormSubmission {

         $values = $request->data->get_all();

         $field_values = [];

         $errors = [];

         $validated = [];

         foreach($this->fields as $name => $field){

             $value = $values[$name] ?? null;

             $field_values[$name] = $value;

             $rules = $field->get_rules();

             $validator = new FieldValidator(
                 rules: array_filter($rules, fn($r) => $r !== null),
                 array: false //$this->multiple ?? false
             );

             $result = $validator->validate($name, $value);

             if(!$result->isvalid){
                 $field->errors($result->errors);
                 $errors[$name] = $result->errors;
             }else{
                 $validated[$name] = $result->normalized;
             }

             $field->value($result->normalized);
         }

         $this->submission = new FormSubmission(
             values:    $field_values,
             validated: $validated,
             errors:    $errors,
             submitted: true
         );

         return $this->submission;
     }

     public function is_submitted(): bool {
         return $this->submission?->is_submitted() ?? false;
     }

     public function is_valid(): bool {
         return $this->submission?->is_valid() ?? false;
     }

     public function has_errors(): bool {
         return $this->submission?->has_errors() ?? false;
     }

     public function errors(): array {
         return $this->submission?->errors() ?? [];
     }

     public function value(string $name, mixed $default = null): mixed {
         return $this->submission?->value($name, $default) ?? $this->fields[$name]?->get_value() ?? $default;
     }

     public function values(): array {
         return $this->submission?->values() ?? [];
     }

     public function validated(): array {
         if($this->submission === null){
             throw new RuntimeException('The form has not been submitted.');
         }

         return $this->submission->validated();
     }

     public function save() : mixed {

         $data = $this->validated();

         if(!$this->save_handler){

             $model = $this->model_class;

             return $model::create($data)->now();
         }

         $class = $this->save_handler[0];
         $method = $this->save_handler[1];

         $handler = resolve($class);

         return $handler->$method($data);
     }

     public function update(string $pk) : mixed {

         $data = $this->validated();

         if(!$this->update_handler){

             $model = $this->model_class;

             return $model::update($data)->where($model::get_pk_name()."__eq", $pk)->now();
         }

         $class = $this->save_handler[0];
         $method = $this->save_handler[1];

         $handler = resolve($class);

         return $handler->$method($data, $pk);
     }
}