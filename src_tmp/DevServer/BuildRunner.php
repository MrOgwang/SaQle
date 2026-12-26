<?php

declare(strict_types=1);

namespace SaQle\DevServer;

use RuntimeException;

final class BuildRunner {

     private mixed $process = null;

     private ?int $exit_code = null;

     public function __construct(
         private readonly string $project_root
     ){}

     public function start(): void {
         if($this->is_running()){
             throw new RuntimeException('A build is already running.');
         }

         $cli = $this->project_root.DIRECTORY_SEPARATOR.'saqle';

         if(!is_file($cli)){
             throw new RuntimeException("SaQle CLI was not found: {$cli}");
         }

         $this->process = proc_open(
             [PHP_BINARY, $cli, 'build'],
             [
                 0 => STDIN,
                 1 => STDOUT,
                 2 => STDERR
             ],
             $pipes,
             $this->project_root,
             null,
             ['bypass_shell' => true]
         );

         if(!is_resource($this->process)){
             $this->process = null;

             throw new RuntimeException('Unable to start the SaQle build process.');
         }

         $this->exit_code = null;
     }

     public function is_running(): bool {
         return is_resource($this->process);
     }

     //Returns null while running, otherwise the exit code.
     public function poll(): ?int {

         if(!$this->is_running()){
             return $this->exit_code;
         }

         $status = proc_get_status($this->process);

         if($status['running']){
             return null;
         }

         $this->exit_code = $status['exitcode'];

         proc_close($this->process);

         $this->process = null;

         return $this->exit_code;
     }

     public function build(): int {

         $this->start();

         while (($result = $this->poll()) === null) {
             usleep(100_000);
         }

         return $result;
     }

     public function stop(): void {

         if(!$this->is_running()){
            return;
         }

         $status = proc_get_status($this->process);

         if($status['running']){
             proc_terminate($this->process);
         }

         proc_close($this->process);

         $this->process = null;
     }

     public function __destruct(){
         $this->stop();
     }
}
