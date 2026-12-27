<?php

declare(strict_types=1);

namespace SaQle\DevServer;

use InvalidArgumentException;
use RuntimeException;

final class ServerManager {

     private mixed $process = null;

     private string $stdout;
     private string $stderr;

     public function __construct(
         private readonly string $project_root,
         private readonly string $host = '127.0.0.1',
         private readonly int $port = 8000,
         private readonly ?string $public_host = null
     ){
         if($port < 1 || $port > 65535){
             throw new InvalidArgumentException('Invalid development server port.');
         }

         if(trim($host) === ''){
             throw new InvalidArgumentException('Development server bind host cannot be empty.');
         }

         $log_id = substr(hash('sha256', $project_root . ':' . $port), 0, 16);

         $this->stdout = sys_get_temp_dir().DIRECTORY_SEPARATOR."saqle-dev-server-{$log_id}.log";

         $this->stderr = sys_get_temp_dir().DIRECTORY_SEPARATOR."saqle-dev-server-error-{$log_id}.log";
     }

     public function start(): void {

         if(is_resource($this->process)){
             throw new RuntimeException('Development server is already started.');
         }

         $public_dir = $this->project_root.DIRECTORY_SEPARATOR.'Public';

         $entrypoint = $public_dir.DIRECTORY_SEPARATOR.'index.php';

         $router = __DIR__.DIRECTORY_SEPARATOR.'Resources'.DIRECTORY_SEPARATOR.'Router.php';

         if(!is_file($entrypoint)){
             throw new RuntimeException("Application entry point not found: {$entrypoint}");
         }

         if(!is_file($router)){
             throw new RuntimeException("Development router not found: {$router}");
         }

         $environment = getenv();

         if(!is_array($environment)){
             $environment = [];
         }

         $environment['SAQLE_DEV_PUBLIC_DIR'] = $public_dir;
         $environment['SAQLE_DEV_ENTRYPOINT'] = $entrypoint;

         $null_device = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';

         $address = $this->format_bind_address();

         $command = [
             PHP_BINARY,
             '-S',
             $address,
             '-t',
             $public_dir,
             $router
         ];

         $this->process = proc_open(
             $command,
             [
                 0 => ['file', $null_device, 'r'],
                 1 => ['file', $this->stdout, 'a'],
                 2 => ['file', $this->stderr, 'a']
             ],
             $pipes,
             $this->project_root,
             $environment,
             ['bypass_shell' => true]
         );

         if(!is_resource($this->process)){
             throw new RuntimeException('Unable to start PHP development server.');
         }

         if(!$this->wait_until_ready()){

             $error = $this->get_errors();

             $this->stop();

             throw new RuntimeException('Development server failed to start.'.($error ? PHP_EOL . $error : ''));
         }

         register_shutdown_function([$this, 'stop']);
     }

     private function format_bind_address(): string {

         $host = $this->host;

         // PHP expects IPv6 addresses to be enclosed in brackets.
         if(str_contains($host, ':') && !str_starts_with($host, '[')){
             $host = "[{$host}]";
         }

         return "{$host}:{$this->port}";
     }

     private function get_probe_host(): string {

         return match($this->host){
             '0.0.0.0' => '127.0.0.1',
             '::' => '::1',
             default => trim($this->host, '[]')
         };
     }

     private function wait_until_ready(): bool {

         $deadline = microtime(true) + 5;

         $probe_host = $this->get_probe_host();

         while(microtime(true) < $deadline){

             $connection = @fsockopen(
                 $probe_host,
                 $this->port,
                 $errno,
                 $errstr,
                 0.2
             );

             if(is_resource($connection)){
                 fclose($connection);
                 return true;
             }

             if(!is_resource($this->process)){
                 return false;
             }

             $status = proc_get_status($this->process);

             if(!$status['running']){
                 return false;
             }

             usleep(100_000);
         }

         return false;
     }

     public function wait(): void {

         while(is_resource($this->process)){

             $status = proc_get_status($this->process);

             if(!$status['running']){
                 break;
             }

             usleep(200_000);
         }
     }

     public function stop(): void {

         if(!is_resource($this->process)){
             return;
         }

         $status = proc_get_status($this->process);

         if($status['running']){
             proc_terminate($this->process);
         }

         proc_close($this->process);

         $this->process = null;
     }

     public function get_errors(): string {

         return is_file($this->stderr)
             ? (string) file_get_contents($this->stderr)
             : '';
     }

     public function url(): string {

         $host = $this->public_host ?? ($this->host === '0.0.0.0' || $this->host === '::' ? 'localhost' : trim($this->host, '[]'));

         // Bracket IPv6 addresses in URLs.
         if(str_contains($host, ':') && !str_starts_with($host, '[')){
             $host = "[{$host}]";
         }

         $port = $this->port === 80 ? '' : ":{$this->port}";

         return "http://{$host}{$port}";
     }

     public function __destruct(){
         $this->stop();
     }
}
