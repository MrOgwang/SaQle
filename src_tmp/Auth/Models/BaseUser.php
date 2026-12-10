<?php
namespace SaQle\Auth\Models;

use SaQle\Orm\Entities\Model\Schema\{
	 Model, 
	 Table,
	 NamedForm
};
use SaQle\Auth\Authorization\Authorization;
use SaQle\Auth\Identity\User\Interfaces\{
	 UserInterface,
	 ActorInterface
};
use SaQle\Core\Ui\Forms\Form;

class BaseUser extends Model implements UserInterface, ActorInterface {

	 protected function table_schema(Table $table) : void {

	 	 $avatar_field = Table::image_field()
	 	 ->max_size(10)
	 	 ->upload_to(function(mixed $user){
	 	 	 return saqle_dir()->path('users.avatars', $user->get_data());
	 	 }) 
	 	 ->rename_to(function(mixed $user, string $file_name, int $file_index = 0){
	 	 	 $extension = pathinfo($file_name, PATHINFO_EXTENSION);
	 	 	 return "avatar-".strtolower($user->user_id).".".$extension;
	 	 })
	 	 ->depends_on(['user_id', 'gender'])
	 	 ->resize(['max_width' => 500, 'max_height' => 500])
		 ->storage('local'); 

		 $table->name('users');

	 	 $table->primary_key('user_id');

		 $table->fields([ 
		     'first_name'   => Table::char_field()->required(),
		     'last_name'    => Table::char_field()->required(),
		     'username'     => Table::char_field()->required(),
		     'password'     => Table::password_field()->required()->max_length(255),
		     'is_super_admin' => Table::boolean_field()->required()->render(function($value, $model){
			 	 return $value ? 'Yes' : 'No';
			 })->default(false)->description("Has administrative access to the entire system"),
		     'avatar'       => $avatar_field
		 ]);

		 if(config('tenancy.enabled')){
		 	 $table->fields([
		 	 	 'tenant_id' => Table::char_field()->max_length(255), 
		 	 ]);
		 }

		 $table->name_property(['first_name', 'last_name']);
	 } 

     //check if a user passes a guard
	 public function check(string $action, ...$args) : bool {
	 	 return Authorization::check($action, $this, ...$args);
	 }

	 //check if a user passes a guard and throw an error
	 public function authorize(string $role, ...$args) : bool {
	 	 return Authorization::enforce($role, $this, ...$args);
	 }

	 public function is_guest() : bool {
	 	 return false;
	 }

	 public function actor_id() : mixed {
	 	 return $this->user_id;
	 }

	 #[NamedForm('default_create')]
	 public function create_form(Form $form) : Form {
	 	 $form = parent::create_form($form);

	 	 $tenant_id_field = $form->field('tenant_id');
	 	 if($tenant_id_field){
	 	 	 $tenant_id_field->type('hidden')->value(function($request){
	 	 	 	 //print_r($request);
	 	 	 	 //echo "\nID:".$request->tenant->tenant_id."\n";
	 	 	 	 return $request->tenant ? $request->tenant->tenant_id : "";
	 	 	 });
	 	 }

         return $form;
     }
}
