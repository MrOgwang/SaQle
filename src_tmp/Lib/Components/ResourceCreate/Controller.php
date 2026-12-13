<?php
namespace SaQle\Lib\Components\ResourceCreate;

use SaQle\Http\Message\Message;
use SaQle\Core\Components\Abstracts\AbstractController;
use SaQle\Core\Ui\Forms\FormUtils;
use SaQle\Core\Exceptions\ValidationException;

class Controller extends AbstractController {

	 public function get() : Message { 
	 	 return Message::ok();
	 } 

	 public function post() : Message {

	     $form = FormUtils::make_from_bind($this->context()->props()->get_or_fail('bind'), "create");

	     $form->submit(request());

	     if(!$form->is_valid()){
	     	 throw new ValidationException(context: [
                 'errors' => $form->errors(),
                 'input' => $form->values()
             ]);
	     }

	     $saved = $form->save();

	     return Message::reload()->notify('success', 'Created successfully!');
	 }
}