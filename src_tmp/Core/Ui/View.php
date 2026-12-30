<?php

namespace SaQle\Core\Ui;

use RuntimeException;
use Throwable;
use SaQle\Core\Components\Config\TemplatePosition;

class View {

     private ?string $template = null;

     private ?string $template_path = null;

     private array $data = [];

     public function __construct(array $template){

         $templates = $template['templates'];
         $insert = $template['insert'];

         if(count($templates) === 1){

             $this->template_path = $templates[0];

         }elseif(count($templates) === 2){

             $this->template = $this->compose($templates[0], $templates[1], $insert);
         }
        
     }

     public function set_template(string $template): static {
         $this->template = $template;

         return $this;
     }

     public function set_template_path(string $template_path): static {
         $this->template_path = $template_path;

         return $this;
     }

     public function set_context(array $data): static {
         $this->data = $data;

         return $this;
     }

     //Combine two template files.
     private function compose(string $main_path, string $secondary_path, TemplatePosition $position) : string {

         $main = $this->read_template($main_path);

         $secondary = $this->read_template($secondary_path);

         return match($position){
             TemplatePosition::BEFORE => $secondary.$main,
             TemplatePosition::AFTER => $main.$secondary,
             TemplatePosition::SLOT => $this->insert_into_slot($main, $secondary)
         };
     }

     //Read template contents.
     private function read_template(string $path): string {

         if(!is_file($path) || !is_readable($path)){
             throw new RuntimeException("Template file not found or unreadable: {$path}");
         }

         $content = file_get_contents($path);

         if($content === false){
             throw new RuntimeException("Unable to read template: {$path}");
         }

         return $content;
     }

     // Insert secondary template into the main template slot.
     private function insert_into_slot(string $main, string $secondary) : string {

         $pattern = '/<ui:template\s*\/>/';

         if(!preg_match($pattern, $main)){
             throw new RuntimeException('Main template does not contain a <ui:template /> slot.');
         }

         return preg_replace($pattern, $secondary, $main, 1);
     }

     public function render(): string {

         if($this->template === null && $this->template_path === null){
             throw new RuntimeException("No template provided for view to render!");
         }

         extract($this->data, EXTR_SKIP);

         ob_start();

         try{

             if($this->template !== null){

                 eval('?>'.$this->template);

             }else{

                 if(!is_file($this->template_path)){
                     throw new RuntimeException("Template file not found: {$this->template_path}");
                 }

                 include $this->template_path;

             }

             return ob_get_clean() ?: '';

         }catch(Throwable $e){

             ob_end_clean();

             throw $e;

         }
     }
}