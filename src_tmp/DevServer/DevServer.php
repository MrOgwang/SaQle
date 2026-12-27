<?php

declare(strict_types=1);

namespace SaQle\DevServer;

use SaQle\Console\Cli;
use RuntimeException;
use Throwable;

final class DevServer {

     private BuildRunner $builder;
     private ServerManager $server;
     private Cli $cli;
     private FileWatcher $watcher;

     public function __construct(
         private readonly string $project_root,
         string $host = '127.0.0.1',
         int $port = 8000,
         ?string $public_host = null
     ){
         $this->builder = new BuildRunner($project_root);

         $this->server = new ServerManager($project_root, $host, $port, $public_host);

         $this->cli = new Cli();

         $this->watcher = new FileWatcher(new WatchConfig($project_root));
     }

     public function run(): int {
         try{

             $this->validate_project();

             $this->cli->line();
             $this->cli->info("SaQle Development Server");
             $this->cli->line("-------------------------");
             $this->cli->line();
             $this->cli->info("Building application...");

             $result = $this->builder->build();

             if($result !== 0){
                 $this->cli->line();
                 $this->cli->error("Initial build failed. Server not started");

                 return $result;
             }

             $this->cli->line();
             $this->cli->info("Starting HTTP server...");

             $this->server->start();

             $this->cli->line();
             $this->cli->success("Server ready.");
             $this->cli->line();
             $this->cli->line("URL: ".$this->server->url());

             $this->watcher->watch($this->builder);

             return 0;

         }catch(Throwable $e){
             fwrite(STDERR, PHP_EOL.'  ERROR: '.$e->getMessage().PHP_EOL);

             return 1;

         }finally{
            
             $this->builder->stop();

             $this->server->stop();
         }
     }

     private function validate_project(): void {

         $root = realpath($this->project_root);

         if($root === false){
             throw new RuntimeException('Application root directory does not exist.');
         }

         if(!is_file($root . '/saqle')){
             throw new RuntimeException('SaQle CLI file not found in application root.');
         }

         if(!is_file($root . '/Public/index.php')){
             throw new RuntimeException('Public/index.php was not found.');
         }
     }
}
