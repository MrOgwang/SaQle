<?php

declare(strict_types=1);

namespace SaQle\DevServer;

use RuntimeException;

final class ServerManager {
     private mixed $process = null;

     private string $stdout;
     private string $stderr;

     public function __construct(
         private readonly string $project_root,
         private readonly string $host = '127.0.0.1',
         private readonly int $port = 8000
     ){
         $this->stdout = sys_get_temp_dir().DIRECTORY_SEPARATOR.'saqle-dev-server.log';
         $this->stderr = sys_get_temp_dir().DIRECTORY_SEPARATOR.'saqle-dev-server-error.log';
     }

     public function start(): void {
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

         $command = [
             PHP_BINARY,
             '-S',
             "{$this->host}:{$this->port}",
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

     private function wait_until_ready(): bool {

         $deadline = microtime(true) + 5;

         while(microtime(true) < $deadline){

             $connection = @fsockopen(
                 '127.0.0.1',
                 $this->port,
                 $errno,
                 $errstr,
                 0.2
             );

             if(is_resource($connection)){
                 fclose($connection);
                 return true;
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
        
         return is_file($this->stderr) ? (string) file_get_contents($this->stderr) : '';
     }

     public function url(): string {
         $host = $this->host === '0.0.0.0' ? 'localhost' : $this->host;

         return "http://{$host}:{$this->port}";
     }

     public function __destruct(){
         $this->stop();
     }
}
