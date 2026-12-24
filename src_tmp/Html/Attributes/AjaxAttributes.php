<?php

declare(strict_types=1);

namespace SaQle\Html\Attributes;

use InvalidArgumentException;
use Stringable;

final class AjaxAttributes implements Stringable {

     private const PREFIX = 'data-request-';

     private const MARKER = 'data-request';

     /**
     * @var array<string, string|null>
     */
     private array $attributes = [
         self::MARKER => null
     ];

     /**
     * Set the request URL.
     */
     public function url(string $url): static {
         $url = trim($url);

         if($url === ''){
             throw new InvalidArgumentException('Request URL cannot be empty.');
         }

         return $this->set_attribute('url', $url);
     }

     /**
     * Set the HTTP request method.
     */
     public function method(string $method): static {
         $method = strtoupper(trim($method));

         if(!preg_match('/^[A-Z][A-Z0-9-]*$/D', $method)){
             throw new InvalidArgumentException("Invalid HTTP method: {$method}");
         }

         return $this->set_attribute('method', $method);
     }

     /**
     * Set the request URL and method.
     */
     private function set_method_and_url(string $method, ?string $url = null): static {
         $this->method($method);

         if($url !== null){
             $this->url($url);
         }

         return $this;
     }

     /**
     * GET request.
     */
     public function get(?string $url = null): static {
         return $this->set_method_and_url('GET', $url);
     }

     /**
     * POST request.
     */
     public function post(?string $url = null): static {
         return $this->set_method_and_url('POST', $url);
     }

     /**
     * PUT request.
     */
     public function put(?string $url = null): static {
         return $this->set_method_and_url('PUT', $url);
     }

     /**
     * PATCH request.
     */
     public function patch(?string $url = null): static {
         return $this->set_method_and_url('PATCH', $url);
     }

     /**
     * DELETE request.
     */
     public function delete(?string $url = null): static {
         return $this->set_method_and_url('DELETE', $url);
     }

     /**
     * Specify a form whose data should be collected.
     */
     public function form(string $selector): static {
         $selector = trim($selector);

         if($selector === ''){
             throw new InvalidArgumentException('Form selector cannot be empty.');
         }

         return $this->set_attribute('form', $selector);
     }

     /**
     * Send the request payload as JSON.
     */
     public function json(bool $enabled = true): static {
         return $this->set_toggle_attribute('json', $enabled);
     }

     /**
     * Specify the event that triggers the request.
     */
     public function trigger(string $event): static {
         $event = trim($event);

         if($event === ''){
             throw new InvalidArgumentException('Request trigger cannot be empty.');
         }

         return $this->set_attribute('trigger', $event);
     }

     /**
     * Attach additional request data.
     */
     public function data(array $data): static {
         $json = json_encode(
             $data,
             JSON_THROW_ON_ERROR |
             JSON_UNESCAPED_SLASHES |
             JSON_UNESCAPED_UNICODE
         );

         return $this->set_attribute('data', $json);
     }

     /**
     * Display a confirmation before sending the request.
     */
     public function confirm(string $message): static {
         return $this->set_attribute('confirm', $message);
     }

     /**
     * Set custom loading text.
     */
     public function loading(string $text): static {
         return $this->set_attribute('loading', $text);
     }

     /**
     * Enable or disable success notifications.
     */
     public function success(bool $enabled = true): static {
         return $this->set_attribute('success', $enabled ? 'true' : 'false');
     }

     /**
     * Enable or disable error notifications.
     */
     public function error(bool $enabled = true): static {
         return $this->set_attribute('error', $enabled ? 'true' : 'false');
     }

     /**
     * Enable or disable automatic redirection.
     */
     public function redirect(bool $enabled = true): static {
         return $this->set_toggle_attribute('redirect', $enabled);
     }

     /**
     * Set an attribute.
     */
     private function set_attribute(string $name, ?string $value): static {
         $this->attributes[self::PREFIX . $name] = $value;

         return $this;
     }

     /**
     * Set or remove a boolean attribute.
     */
     private function set_toggle_attribute(string $name, bool $enabled): static {
         $attribute = self::PREFIX . $name;

         if($enabled){
             $this->attributes[$attribute] = null;
         }else{
             unset($this->attributes[$attribute]);
         }

         return $this;
     }

     /**
     * Render the HTML attributes.
     */
     public function render(): string {
         $rendered = [];

         foreach($this->attributes as $name => $value){

             if($value === null){
                 $rendered[] = $name;
                
                 continue;
             }

             $rendered[] = sprintf(
                 '%s="%s"',
                 $name,
                 htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8')
             );
         }

         return implode(' ', $rendered);
     }

     /**
     * Convert the builder into HTML attributes.
     */
     public function __toString(): string {
         return $this->render();
     }
}
