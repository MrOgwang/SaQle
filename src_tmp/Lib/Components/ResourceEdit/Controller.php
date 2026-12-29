<?php
namespace SaQle\Lib\Components\ResourceEdit;

use SaQle\Http\Message\Message;
use SaQle\Core\Components\Abstracts\AbstractController;
use SaQle\Core\Ui\Forms\FormUtils;
use SaQle\Core\Exceptions\ValidationException;

class Controller extends AbstractController { 

	 public function get(int | string $id) : Message {

	 	 $model = request()->route->model_class;

	 	 $object = $model::get()->where($model::get_pk_name()."__eq", $id)->first_or_fail();

	 	 return Message::ok()->with('object', $object);
	 }

	 public function patch(int | string $id, string $_bind) : Message {

	 	 $form = FormUtils::make_from_bind($_bind, "create");

	     $form->submit(request());

	     if(!$form->is_valid()){
	     	 throw new ValidationException(context: [
                 'errors' => $form->errors(),
                 'input' => $form->values()
             ]);
	     }

	     $updated = $form->update($id);

	     return Message::reload()->notify('success', 'Updated successfully!');
	 }
}