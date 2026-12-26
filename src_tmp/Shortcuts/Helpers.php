<?php

use SaQle\Log\FileLogger;
use SaQle\Http\HttpStatus;
use SaQle\Http\Response\Types\RedirectResponse;
use SaQle\Core\Config\ConfigRepository;
use SaQle\Http\Request\Request;
use SaQle\Core\Support\{Directory, AppContext};
use SaQle\Core\Events\{EventBus, Event};
use SaQle\Core\Registries\ComponentRegistry;
use SaQle\Console\CommandContext;
use SaQle\Auth\Otp\{Otp, OtpChallenge, OtpResult};
use SaQle\Html\Attributes\AjaxAttributes;
use SaQle\Core\Support\Environment;

use SaQle\App\App;

if(!function_exists('app')){
     function app() : App {
         return AppContext::get();
     }
}

if(!function_exists('resolve')){
     function resolve(string $abstract, array $parameters = []){
         return app()->container->resolve($abstract, $parameters);
     }
}

if(!function_exists('request')){
     function request(){
         return Request::init();
     }
}

if(!function_exists('command')){
     function command(string $command = "", array $arguments = [], array $options = [], array $raw = []){
         return CommandContext::init(
             command: $command,
             arguments: $arguments,
             options: $options,
             raw: $raw
         );
     }
}

if(!function_exists('log_to_file')){
     function log_to_file(string $log){
         $logger = new FileLogger(path_join([config('base_path'), 'Logs', 'errors.txt']));
         $logger->log_to_file($log);
     }
}

if(!function_exists('config')){
     function config(?string $key = null, mixed $default = null): mixed {
         $repo = app()->container->resolve(ConfigRepository::class);

         if($key === null){
             return $repo;
         }

         return $repo->get($key, $default);
     }
}

if(!function_exists('config_all')){
     function config_all(): mixed {
         return app()->container->resolve(ConfigRepository::class)->all();
     }
}

if(!function_exists('with_config')){
     function with_config(array $overrides, callback $callable): mixed {
         $config = app()->container->resolve(ConfigRepository::class);

         $config->push($overrides);

         try{
             return $callback();
         }finally{
             $config->pop();
         }
     }
}

if (!function_exists('url_join')){
     /**
     * Join URL segments using forward slashes.
     *
     * Examples:
     *  url_join(['https://example.com', 'api', 'users']);
     *      => https://example.com/api/users
     *
     *  url_join(['http://localhost:8080/', '/admin/', '/users']);
     *      => http://localhost:8080/admin/users
     *
     *  url_join(['https://example.com', '', null, 'images', 'logo.png']);
     *      => https://example.com/images/logo.png
     */
     function url_join(array $parts, bool $trailing_slash = false) : string {
        if(empty($parts)) {
            return '';
        }

        $clean = [];

        foreach ($parts as $index => $part) {
            if ($part === '' || $part === null) {
                continue;
            }

            // URLs always use forward slashes
            $part = str_replace('\\', '/', $part);

            if (empty($clean)) {
                // Preserve the scheme (https://, ftp://, etc.)
                $clean[] = rtrim($part, '/');
            } else {
                $clean[] = trim($part, '/');
            }
        }

        $url = implode('/', $clean);

        return $trailing_slash
            ? rtrim($url, '/') . '/'
            : $url;
    }
}

if(!function_exists('path_join')){
     function path_join(array $parts, bool $trailing_slash = false): string {
         $separator = DIRECTORY_SEPARATOR;
         $clean = [];

         foreach($parts as $index => $part){
             if($part === '' || $part === null) {
                 continue;
             }

             $part = str_replace(['/', '\\'], $separator, $part);

             if($index === 0){
                 $clean[] = rtrim($part, $separator);
             }else{
                 $clean[] = trim($part, $separator);
             }
         }

         $path = implode($separator, $clean);

         return $trailing_slash ? rtrim($path, '/\\').$separator : $path;
     }
}

if(!function_exists('base_path')){
     function base_path(...$parts) : string {
         array_unshift($parts, config('base_path'));
         return path_join($parts);
     }
}

if(!function_exists('redirect')){
     function redirect(string $url, int $status = HttpStatus::FOUND): never {
         if(!headers_sent()){
             http_response_code($status);
             header("Location: {$url}");
         }

         exit;
     }
}

if(!function_exists('to_session')){
     function to_session(string $key, callable $data_source, bool $persistent = false){
         $data = $data_source();

         $request = Request::get();
         $request->session()->set($key, $data, $persistent);

         return $data;
     }
}

if(!function_exists('from_session')){
     function from_session(string $key, ?callable $data_source = null, bool $latest = false){
         $request = Request::init();
         if(!$request->session()->exists($key) || $latest)
             return $data_source ? $data_source() : null;

         return $request->session()->get($key, null);
     }
}

if(!function_exists('str_limit')){
     function str_limit(string $value, int $limit = 100, string $end = '…'): string {
         return mb_strimwidth($value, 0, $limit, $end, 'UTF-8');
     }
}

if(!function_exists('env')){
     function env(string $key, mixed $default = null): mixed {
         $key = strtoupper($key);
         
         //Prefer $_ENV
         if(isset($_ENV[$key])) return $_ENV[$key];

         //Fallback to getenv()
         $value = getenv($key);
         if($value !== false) return $value;

         //Fallback to $_SERVER (some servers populate env here)
         if(isset($_SERVER[$key])) return $_SERVER[$key];

         //If nothing found, return default
         return $default;
     }
}

if (!function_exists('saqle_validate')){

    /**
     * Global helper to validate a value using a registered validator.
     * Returns boolean only.
     *
     * @param string $rule Rule name registered in the app, e.g., 'email', 'min_length'
     * @param mixed $threshold The threshold/value of the rule, e.g., true, 5, ['red','green']
     * @param mixed $value The value to validate
     * @param array $context Optional context
     * @return bool True if value passes validation, false otherwise
     * @throws Exception
     */
    function saqle_validate(string $rule, mixed $threshold, mixed $value, array $context = []): bool {
        // Fetch app instance (assumes you have a global app helper)
        if (!function_exists('app')) {
            throw new Exception("Global helper 'app()' is required to access validator registry.");
        }

        $app = app(); // returns your SaQle app instance

        // Check if rule exists in registry
        if (!$app->rules->has($rule)) {
            throw new Exception("Validator for rule '{$rule}' is not registered in the app.");
        }

        // Get validator class and instantiate
        $validator_class = $app->rules->get($rule);
        
        $validator = new $validator_class();

        // Run validation
        $result = $validator->validate($rule, $value, $threshold, $context);

        // Return boolean only
        return $result->isvalid;
    }
}

if(!function_exists('saqle_dir')){
     function saqle_dir(): Directory {
         return new Directory();
     }
}

if(!function_exists('event')){
     function event(Event $event) : void {
         $bus = resolve(EventBus::class);
         $bus->dispatch($event);
     }
}

if(!function_exists('encrypt')){
     function encrypt($plain_text, $key = '', $salt = ''){
         $secret_key = hash_pbkdf2("sha256", $key, $salt, 10000, 32, true); // 32 bytes for AES-256

         $iv = openssl_random_pseudo_bytes(16); // 128-bit IV

         $encrypted = openssl_encrypt($plain_text, 'AES-256-CBC', $secret_key, OPENSSL_RAW_DATA, $iv);

         if($encrypted === false){
             throw new Exception('Encryption failed');
         }
         
         return base64_encode($iv.$encrypted);
     }
 }

 if(!function_exists('decrypt')){
     function decrypt($encrypted_text, $key = '', $salt = ''){
         $secret_key = hash_pbkdf2("sha256", $key, $salt, 10000, 32, true); // 32 bytes for AES-256

         $decoded = base64_decode($encrypted_text, true);

         if($decoded === false || strlen($decoded) < 17){
             return false;
         }

         $iv = substr($decoded, 0, 16);
         $ciphertext = substr($decoded, 16);

         return openssl_decrypt($ciphertext, 'AES-256-CBC', $secret_key, OPENSSL_RAW_DATA, $iv);
     }
}

if(!function_exists('base64_to_url')) {
     function base64_to_url(string $b64): string {
         return rtrim(strtr($b64, '+/', '-_'), '=');
     }
}

if(!function_exists('url_to_base64')){
     function url_to_base64(string $url): string {
         $b64 = strtr($url, '-_', '+/');

         $padding = strlen($b64) % 4;

         if ($padding > 0) {
            $b64 .= str_repeat('=', 4 - $padding);
         }

         return $b64;
     }
}

if(!function_exists('mask_email')){
     function mask_email(?string $email = null): string {
         if(!$email)
             return $email;

         [$name, $domain] = explode('@', $email);

         $visible = substr($name, 0, 3);
         $masked = str_repeat('*', max(strlen($name) - 3, 0));

         return $visible.$masked.'@'.$domain;
     }
}

if(!function_exists('mask_phone')){
     function mask_phone(?string $phone = null): string {
         if(!$phone)
             return $phone;
         
         $start = substr($phone, 0, 3);
         $end = substr($phone, -2);
         $masked = str_repeat('*', strlen($phone) - 5);

         return $start.$masked.$end;
     }
}

if(!function_exists('asset')){
     function asset(string $path, ?string $component = null) : string {

         //Public asset
         if(!$component){
             return url_join([config('app.domain.root'), $path]);
         }

         $c = ComponentRegistry::get_or_fail($component, true);

         $component_path = $c->get_path();

         //Make sure the requested asset actually exists
         $asset_path = realpath(path_join([$component_path, 'Assets', $path]));

         if($asset_path === false || !is_file($asset_path) || !is_readable($asset_path)){
             throw new RuntimeException("Component asset [$asset_path] does not exist.");
         }

         //Prevent ../ from escaping the component directory.
         if(!str_starts_with($asset_path, $component_path.DIRECTORY_SEPARATOR)){
             throw new RuntimeException('Invalid component asset path.');
         }

         /*
         * The URL doesn't expose the filesystem path.
         *
         * We encode the component + relative path and sign it.
         */ 
         $payload = base64_to_url(
             base64_encode(json_encode([
             'component' => $component,
             'path'      => $path,
         ])));

         $signature = hash_hmac('sha256', $payload, config('app.key'));

         return url_join([config('app.domain.root'), '__asset', $payload.'.'.$signature]);
     }
}

if(!function_exists('send_otp')){
     function send_otp(string $recipient, string $purpose, string $delivery, array $params = []) : OtpChallenge {
         return Otp::send(
             recipient:  $recipient,
             purpose:    $purpose,
             delivery:   $delivery,
             params:     $params
         );
     }
}

if(!function_exists('verify_otp')){
     function verify_otp(string $challenge_id, string $code) : OtpResult {
         return Otp::verify(
             id:   $challenge_id,
             code: $code
         );
     }
}

if(!function_exists('resend_otp')){
     function resend_otp(string $challenge_id) : OtpResult {
         return Otp::resend(id: $challenge_id);
     }
}

if(!function_exists('ajax')){
     function ajax(): AjaxAttributes{
         return new AjaxAttributes();
     }
}

if(!function_exists('environment')){
     function environment(): Environment{
         return Environment::current();
     }
}