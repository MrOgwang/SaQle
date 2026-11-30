<?php

namespace SaQle\Core\Config;

use SaQle\Core\Assert\Assert;
use RecursiveIteratorIterator;
use RecursiveDirectoryIterator;
use SaQle\Modules\Asset\Asset;
use SaQle\Modules\Admin\Admin;
use SaQle\Modules\Platform\Platform;
use SaQle\Lib\Lib;

final class Config {

     public static function merge(array $config): array {
         $defaults = self::defaults();

         print_r($defaults);
         print_r($config);
         $merged = array_replace_recursive($defaults, $config);
         print_r($merged);

         return $merged;
     }

     public static function load_configurations(string $config_dir) : array {
         if(!is_dir($config_dir))
             return [];
         
         $config = [];

         $iterator = new RecursiveIteratorIterator(
             new RecursiveDirectoryIterator($config_dir)
         );

         foreach($iterator as $file){
             if(!$file->isFile() || $file->getExtension() !== 'php'){
                 continue;
             }

             $file_path = $file->getRealPath();
             $file_config = require $file_path;

             //Ensure config is a key => value array
             Assert::isNonEmptyMap(
                 $file_config,
                "The configuration file: {$file_path} must return a key => value array"
             );

             //Get file name without extension as namespace
             $namespace = strtolower(pathinfo($file->getFilename(), PATHINFO_FILENAME));

             $config[$namespace] = [];

             //Flatten keys with namespace
             foreach($file_config as $key => $value){
                 $config[$namespace][$key] = $value;
             }
         }

         return $config;
     }

     private static function defaults(): array {
         $config_dir = __DIR__."/Defaults";

         return self::load_configurations($config_dir);
     }

     public static function get_framework_configs($environment, $base_path, $framework_path, $document_root){
         return [
             //the environment
             'environment'   => $environment,

             //project root directory
             'base_path'     => $base_path,

             //framework path
             'framework_path' => $framework_path,

             //project document root
             'document_root' => $document_root,

             /**
             * The directory in which class mappings will be cached. 
             * This is used by the framework and cannot be customized
             * at the moment
             * */
             'class_mappings_dir' => '/storage/framework/build/cache/mappings/',

             /**
             * The directory in which compiled views will be cached. 
             * This is used by the framework and cannot be customized
             * at the moment
             * */
             'templates_cache_dir' => '/storage/framework/build/cache/templates/',

             /**
             * The directory in which compiled assets(css/js/media) will be cached. 
             * This is used by the framework and cannot be customized
             * at the moment
             * */
             'assets_cache_dir' => '/storage/framework/build/cache/assets/',

             /**
             * The directory in which compiled forms will be cached. 
             * This is used by the framework and cannot be customized
             * at the moment
             * */
             'forms_cache_dir' => '/storage/framework/build/cache/forms/',

             'saqle_models_dirs' => [
                 realpath(__DIR__.'/../../Core/Migration/Models'),
                 realpath(__DIR__.'/../../Core/Queue/Models'),
                 realpath(__DIR__.'/../../Session/Models'),
                 realpath(__DIR__.'/../../Auth/Models')
             ],

             'static_assets_route' => '/private-asset',

             'protected_file_component' => 'saqle.asset.protectedfile',

             'static_assets_component' => 'saqle.asset.staticfile',

             'framework_modules' => [
                 Lib::class,
                 Asset::class,
                 Admin::class,
                 Platform::class
             ],

             //Default frame work connection.
             'framework_connection' => 'framework',

             /**
              * Default framework database
              * 
              * Note: The default framework database is added to the db config
              * automatically on app startup, therefore it is important that its name
              * is derived from the default_database set by the developer.
              * 
              * This is important especially for shared hosting deployment
              * */
             'framework_database' => function($config){
                 return $config->get('db.default_database').'_system';
             },

             'system_url_prefix' => '/saqle/',

             'session_tenant_key' => '__tenant',

             'page_component' => 'saqle.lib.page',

             'error_component' => 'saqle.lib.error'
         ];
     }
}
