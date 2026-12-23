<?php
namespace SaQle\Build\Commands;

use SaQle\Core\Support\Cli;
use SaQle\Console\{
     Command, 
     CommandContext
};
use SaQle\Console\Signature\Signature;

class PublishAssets extends Command {

     public function signature(): Signature {
         return Signature::make();
     }

     public function handle(CommandContext $context) : int {

         $context->output()->line("Publishing framework assets to your public directory\n");

         $asset_categories = [
             'js' => [
                 'saqle-request.js'
             ],

             'css' => [
                 'saqle-request.css'
             ],

             'images' => [

             ]
         ];

         foreach($asset_categories as $cat => $assets){

             $context->output()->line("Now publishing: {$cat}\n");

             $dir_key = "app.assets.directories.".$cat;

             $origin_dir = path_join([config('framework_path'), 'resources/assets', $cat]);

             if(!is_dir($origin_dir)){

                 $context->output()->error("The origin directory for {$cat} does not exist!\n");

                 continue;
             }

             $destination_dir = path_join([config('base_path'), 'Public', config($dir_key), 'saqle']);

             if(!is_dir($destination_dir)){
                 saqle_dir()->create($destination_dir);
             }

             foreach($assets as $file){

                 $origin_file = path_join([$origin_dir, $file]);

                 if(!is_file($origin_file)){

                     $context->output()->error("The origin file {$origin_file} does not exist!\n");

                     continue;
                 }

                 $destination_file = path_join([$destination_dir, $file]);

                 $context->output()->info("Moving: {$origin_file} ===> {$destination_file}\n");

                 if(!copy($origin_file, $destination_file)) {
                     $context->output()->error("Unable to publish asset: {$origin_file}\n");
                 }
             }
         }

         $context->output()->line("Asset publishing complete!\n");

         return 0;
     }
}
