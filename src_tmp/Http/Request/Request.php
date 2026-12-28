<?php
/**
 * This file is part of SaQle framework.
 * 
 * (c) 2018 SaQle
 * 
 * For the full copyright and license information, please view the LICENSE file
 * that was ditributed with the source code
 * */

/**
 * The request object
 * 
 * @pacakge SaQle
 * @author  Wycliffe Omondi Otieno <wycliffomondiotieno@gmail.com>
 * */
namespace SaQle\Http\Request;

use SaQle\Session\Session;
use SaQle\Core\Data\Data;
use SaQle\Routing\MatchedRoute;
use SaQle\Auth\Models\{
     BaseUser, 
     BaseTenant
};
use SaQle\Http\Response\ResponseType;
use SaQle\Middleware\Interfaces\Pipeable;
use SaQle\Core\Components\Component;
use Closure;

class Request implements Pipeable {

	 private static $instance;

     private string $method;

     private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

     private const UNSAFE_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

     public ?Data $attributes = null {
         set(?Data $value){
             $this->attributes = $value;
         }

         get => $this->attributes;
     }

     //a wrapper around superglobals $_POST, $_GET and $_PATCH data
     public ?Data $data = null {
         set(?Data $value){
             $this->data = $value;
         }

         get => $this->data;
     }

     //a wrapper around session
     private session $session;

     //a wrapper around request headers
     public ?Data $headers = null {
         set(?Data $value){
             $this->headers = $value;
         }

         get => $this->headers;
     }

     //a wrapper around request cookies
     public ?Data $cookies = null {
         set(?Data $value){
             $this->cookies = $value;
         }

         get => $this->cookies;
     }

     //path queries
     public ?Data $queries = null {
         set(?Data $value){
             $this->queries = $value;
         }

         get => $this->queries;
     }

     //path params
     public ?Data $params = null {
         set(?Data $value){
             $this->params = $value;
         }

         get => $this->params;
     }

     //the user who is currently logged in
     public ?BaseUser $user {
         get {
            return $this->session->get('user', null);
         }
     }

     //the current session tenant
     public ?BaseTenant $tenant {
         get {
            return $this->session->get(config('session_tenant_key'), null);
         }
     }

     //the selected route object
     public ?MatchedRoute $route = null {
         set(?MatchedRoute $value){
             $this->route = $value;
         }

         get => $this->route;
     }

     public ResponseType $responsetype = ResponseType::HTML {
         set(ResponseType $value){
             $this->responsetype = $value;
         }

         get => $this->responsetype;
     }

     //the component that is executed
     public ?Component $target = null {
         set(?Component $value){
             $this->target = $value;
         }
 
         get => $this->target;
     }

     //prevent direct creation of request object
	 private function __construct(){
         $this->method     = $this->detect_method();
         $this->data       = new Data();
         $this->headers    = new Data();
         $this->cookies    = new Data();
         $this->queries    = new Data();
         $this->params     = new Data();
         $this->session    = new Session();
         $this->attributes = new Data();
     }

     //prevent cloning and serialization of request object
     private function __clone(){}
     public function __wakeup(){}

     private function detect_method() : string {

         $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

         if($method === 'POST'){

             $override = isset($_POST['_method']) ? 
             strtoupper($_POST['_method']) : 
             (isset($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']) ? 
             strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']) : null);

             $allowed = ['PUT', 'PATCH', 'DELETE'];

             if(in_array($override, $allowed, true)) {
                 $method = $override;
             }
         }

         return strtoupper($method);
     }

     //initialize a new request object
     public static function init() : Request {
         return self::$instance ??= new self();
     }

     public static function get() : Request {
         return self::$instance;
     }

     //helper functions

     public function add_context(string $name, mixed $value, bool $session = false){
         $this->session->set($name, $value, $session);
     }

     public function add_query_param(string $name, mixed $value){
         $this->queries->set($name, $value);
     }

     public function add_path_param(string $name, mixed $value){
         $this->params->set($name, $value);
     }

     public function host(){
         return $_SERVER['HTTP_HOST'];
     }

     public function uri(){
         return $_SERVER['REQUEST_URI'] ?? '/';
     }

     public function path(){
         return parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
     }

     public function method() : string {
         return $this->method;
     }

     public function header(string $name): ?string {
         return $_SERVER['HTTP_'.strtoupper(str_replace('-', '_', $name))] ?? null;
     }

     public function accepts(string $mime): bool {
         $accept = $this->header('Accept');
         return $accept && str_contains($accept, $mime);
     }

     public function path_starts_with(array $prefixes): bool {
         $path = $this->path();
         foreach ($prefixes as $prefix) {
             if (str_starts_with($path, rtrim($prefix, '/'))) {
                 return true;
             }
         }
         return false;
     }

     //request scope helpers

     public function scope(){
         return $this->route->prefix ? RequestScope::API->value : RequestScope::WEB->value;
     }

     public function is_api_request() : bool {
         return $this->route->prefix ? true : false;
     }

     public function is_web_request() : bool {
         return $this->route->prefix ? false : true;
     }

     //response type helpers
     public function expects_json() : bool {
         return $this->responsetype === ResponseType::JSON;
     }

     public function expects_html() : bool {
         return $this->responsetype === ResponseType::HTML;
     }

     public function expects_sse() : bool {
         return $this->responsetype === ResponseType::SSE;
     }

     public function session() : Session {
         return $this->session;
     }

     public function is(string $method): bool {
         return $this->method === strtoupper($method);
     }

     public function is_get() : bool {
         return $this->is('GET');
     }

     public function is_safe() : bool {
         return in_array($this->method, self::SAFE_METHODS, true);
     }

     public function is_unsafe() : bool {
         return in_array($this->method, self::UNSAFE_METHODS, true);
     }
     
     /**
      * Return all the local middleware assigned
      * to current route
      * */
     public function middleware() : array {
         return $this->route->middleware;
     }

     public function is_navigation_request(): bool {

         $mode = strtolower((string)$this->header('Sec-Fetch-Mode'));

         $dest = strtolower((string)$this->header('Sec-Fetch-Dest'));

         return $mode === 'navigate' && $dest === 'document';
     }

     public function is_async_request(): bool {

         //A browser navigation is never an async request.
         if($this->is_navigation_request()){
             return false;
         }

         //XMLHttpRequest convention.
         if(strtolower((string)$this->header('X-Requested-With')) === 'xmlhttprequest'){
             return true;
         }

         //Modern fetch requests.
         $mode = strtolower((string)$this->header('Sec-Fetch-Mode'));

         $dest = strtolower((string)$this->header('Sec-Fetch-Dest'));

         return in_array($mode, ['cors', 'same-origin'], true) && $dest !== 'document';
     }
}
