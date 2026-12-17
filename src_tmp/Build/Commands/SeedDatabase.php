<?php
namespace SaQle\Build\Commands;

use SaQle\Build\Utils\MigrationUtils;
use SaQle\Console\{
     Command, 
     CommandContext
};
use SaQle\Console\Signature\Signature;
use SaQle\Core\Support\Cli;
use SaQle\Core\Support\Db;



class SeedDatabase extends Command {

     public function signature(): Signature {
         return Signature::make();
     }

     public function handle(CommandContext $context) : int {

         $schema_class = Db::get_system_schema();

         if($schema_class){

             $system_schema = new $schema_class();

             $seeders = $system_schema->get_seeders();

             foreach($seeders as $model => $file){

                 if(!file_exists($file)){
                     continue;
                 }

                 $data = include_once $file;

                 if(!$data){
                     continue;
                 }

                 foreach($data as $d){
                     $model::using(system_connection())->create($d)->now();
                 }
             }
         }

         return 0;
     }
}
