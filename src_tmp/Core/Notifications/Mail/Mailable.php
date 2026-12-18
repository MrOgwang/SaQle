<?php

namespace SaQle\Core\Notifications\Mail;

use Exception;
use SaQle\Core\Notifications\Mail\Events\{
     MailSending, 
     MailSent, 
     MailFailed
};
use SaQle\Core\Support\{
     QueueJob,
     Queueable
};
use SaQle\Core\Notifications\Interfaces\Notifier;

abstract class Mailable implements Notifier, Queueable {

     use QueueJob;

     protected array  $data        = [];
     public    array  $to          = [];
     public    array  $cc          = [];
     public    array  $bcc         = [];
     public    array  $attachments = [];
     public    string $subject     = '';
     public    string $body        = '';
     public    bool   $is_html     = true;

     public function __construct(array $data = []){
         $this->data = $data;
     }

     abstract public function build() : void;

     public function send() : bool {

         $this->build();

         event(new MailSending($this));

         $success = (new MailManager())->send($this);

         if($success){
             event(new MailSent($this));
         }else{
             event(new MailFailed($this));
         }

         return $success;
     }

     public function to(string $email, string $name = '') : static {
         
         $this->to[] = [$email, $name];

         return $this;
     }

     public function cc(string $email, string $name = '') : static {
         
         $this->cc[] = [$email, $name];

         return $this;
     }

     public function bcc(string $email, string $name = '') : static {
         
         $this->bcc[] = [$email, $name];

         return $this;
     }

     public function subject(string $subject) : static {
         
         $this->subject = $subject;

         return $this;
     }

     public function view(string $path, array $data = []) : static {
         
         $this->body = $this->render_view($path, $data);

         return $this;
     }

     protected function render_view(string $path, array $data) : string {
         if(!file_exists($path)){
             throw new Exception("Mail template not found: {$path}");
         }

         $html = file_get_contents($path);

         foreach ($data as $key => $value){
             $html = str_replace('{{ '.$key.' }}', $value, $html);
             $html = str_replace('{{'.$key.'}}', $value, $html);
         }

         return $html;
     }

     public function attach(string $path, string $name = '') : static {
         
         $this->attachments[] = [$path, $name];

         return $this;
     }

     //queueing methods

     public function queue_job_handler() : array {
         return ['send' => []];
     }

     public function queue_job_payload() : array {
         return $this->data;
     }

     public static function init_queue_job(array $data) : Queueable {
         return new static($data);
     }

     public function default_queue() : string {
         return config('app.queue.routing', [])['mail'] ?? "emails";
     }
}