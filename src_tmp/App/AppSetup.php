<?php

namespace SaQle\App;

use SaQle\Core\Config\Config;
use SaQle\Core\Support\Environment;
use SaQle\Core\Support\FrameworkEnvironment;
use Dotenv\Dotenv;
use Closure;
use RuntimeException;

final class AppSetup {

     public ?Closure $environment_loader = null;

     public ?string $framework_path = null;

     public string $base_path;

     public string $document_root;

     public string $config_dir;

     public Environment $environment = Environment::DEVELOPMENT;

     public array $providers = [];

     public ?MiddlewareBuilder $http_middleware = null;

     public ?MiddlewareBuilder $console_middleware = null;

     public array $cors = [];

     public array $commands = [];

     public function initialize() : void {

         $base_path = $this->base_path;

         $this->environment_loader = function(Environment $environment) use ($base_path){

             $env_dir = $base_path.'/env/'.$environment->value;

             if(file_exists($env_dir.'/.env')){
                 Dotenv::createImmutable($env_dir)->load();
             }else{
                 throw new RuntimeException("No .env file found for ".$environment->value);
             }
         };

         $this->framework_path = FrameworkEnvironment::framework_path();
     } 
     
     public function get_framework_configs(){
         return Config::get_framework_configs(
             $this->environment->value, 
             $this->base_path, 
             $this->framework_path, 
             $this->document_root
         );
     }

     public function get_project_configs(){

         $config = !$this->config_dir ? [] : Config::load_configurations($this->config_dir);
         
         return Config::merge($config);
     }
}
