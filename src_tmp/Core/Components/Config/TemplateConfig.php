<?php

namespace SaQle\Core\Components\Config;

use RuntimeException;

class TemplateConfig {

	 private ?string $_template = null;

	 private TemplatePosition $_insert = TemplatePosition::MAIN;

	 public function template(string $template) : static {

	 	 $template = trim($template);

	 	 if($template === ""){
	 	 	 throw new RuntimeException("Template cannot be empty!");
	 	 }

	 	 $this->_template = $template;

	 	 return $this;
	 }

	 public function insert_into_slot(){
	 	 $this->_insert = TemplatePosition::SLOT;
	 }

	 public function replace_main(){
	 	 $this->_insert = TemplatePosition::MAIN;
	 }

	 public function insert_after_main(){
	 	 $this->_insert = TemplatePosition::AFTER;
	 }

	 public function insert_before_main(){
	 	 $this->_insert = TemplatePosition::BEFORE;
	 }

	 public function get_template() : ?string {
	 	 return $this->_template;
	 }

	 public function get_insert_position() : TemplatePosition {
	 	 return $this->_insert;
	 }
}