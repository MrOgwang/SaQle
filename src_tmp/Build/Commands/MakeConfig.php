<?php
namespace SaQle\Build\Commands;

use Exception;
use SaQle\Core\Support\Cli;
use SaQle\Console\{
     Command, 
     CommandContext
};
use SaQle\Console\Signature\Signature;

final class MakeConfig extends Command {

     public function signature(): Signature {
         return Signature::make()
         ->argument(
             name: 'name',
             required: true,
             description: 'The name of the configuration file to create'
         );
     }

     public function handle(CommandContext $context) : int {

         $name = ucfirst($context->argument('name'));

         $path = path_join([config('base_path'), 'config', $name.".php"]);

         self::create_config_file($path);

         Cli::print("Config file {$name} created successfully in {$path}.\n");

         return 0;
     }

     private static function create_config_file($path){
         $content = <<<PHP
<?php

return [
    //write your configuration keys here.
];

?>

PHP;

         file_put_contents($path, $content);
     }
}
