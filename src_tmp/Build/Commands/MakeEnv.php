<?php
namespace SaQle\Build\Commands;

use SaQle\Core\Support\Cli;
use SaQle\Console\{
     Command, 
     CommandContext
};
use SaQle\Console\Signature\Signature;

class MakeEnv extends Command {

     public function signature(): Signature {
         return Signature::make();
     }

     public function handle(CommandContext $context) : int {

         Cli::print("Creating a development .env file\n");

         $origin_file = path_join([config('base_path'), '.env.example']);
         $destination_dir = path_join([config('base_path'), 'Env', 'Development']);
         $destination_file = path_join([$destination_dir, '.env']);

         if(file_exists($destination_file)){
             Cli::print(".env file already exists");
             return 0;
         }

         if(!file_exists($origin_file)){
             Cli::print(".env.example file not found!");
             return 0;
         }

         if(!is_dir($destination_dir)){
             saqle_dir()->create($destination_dir);
         }

         //get the project folder name
         $project = basename(getcwd());

         //convert to a application name
         $app_name = ucwords(str_replace(['-', '_'], ' ', $project));
         if(str_contains($app_name, " ")){
             $app_name = "'".$app_name."'";
         }

         //domains
         $root_domain = 'www.'.strtolower($project).'.local';

         //database names don't usually contain hyphens
         $db_name = strtolower(str_replace('-', '_', $project));

         //read template
         $contents = file_get_contents($origin_file);

         $overrides = [
             'APP_NAME'        => $app_name,
             'APP_ROOT_DOMAIN' => $root_domain,
             'DB_DATABASE'     => $db_name,
         ];

         foreach($overrides as $key => $value) {
             $contents = preg_replace(
                 '/^' . preg_quote($key, '/') . '=.*/m',
                 $key . '=' . $value,
                 $contents
             );
         }

         file_put_contents($destination_file, $contents);

         //reload the app
         $app = require config('base_path').'/src/Bootstrap/Console.php';

         Cli::print("Created a development .env file\n");

         return 0;
     }
}
