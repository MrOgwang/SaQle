<?php
namespace SaQle\Build\Commands;

use Exception;
use SaQle\Console\{
     Command, 
     CommandContext
};
use SaQle\Console\Signature\Signature;

final class MakeAdmin extends Command {

     public function signature(): Signature {
         return Signature::make()
         ->argument(
             name: 'name',
             required: false,
             description: 'The name of the admin module'
         );
     }

     public function handle(CommandContext $context) : int {

         $name = ucfirst($context->argument('name', 'Admin'));

         $context->output()->info("Making admin module: {$name}");

         $module_base = path_join([config('base_path'), "src", "Modules", $name]);

         //create module file
         $namespace = "App\\Modules\\".$name;

         $module_base = path_join([config('base_path'), "Src", "Modules", $name]);

         saqle_dir()->create($module_base);

         self::create_module($module_base, $name, $namespace);

         $context->output()->success("Admin module {$name} created successfully.\n");

         return 0;
     }

     private static function create_module($module_base, $name, $namespace){
         
         $content = <<<PHP
<?php

namespace {$namespace};

use SaQle\App\App;
use SaQle\Modules\Admin\Admin as DefaultAdmin;
use SaQle\Core\Modules\Config\ModuleConfig;
use SaQle\Core\Services\Container\Container;
use SaQle\Admin\Navigation\NavigationBuilder;
use SaQle\Admin\Resources\ResourceRegistry;

class {$name} extends DefaultAdmin {

     //bind services to the dependecy injection container
     public function register(Container \$container): void {

         parent::register(\$container);

         //do your custom DI registering here
     }

     //configure the module
     public function configure(ModuleConfig \$config) : void {

         parent::configure(\$config);

         //do your custom configuration here
     }

     //initialize your module
     public function boot(App \$app): void {

         parent::boot(\$app);

         //do your custom initialization here.
     }

     //build admin navigation
     public function navigation(NavigationBuilder \$nav) : void {

         parent::navigation(\$nav);

         //do your custom navigation here
     }

     //admin resource operations
     public function resources(ResourceRegistry \$res) : void {

         parent::resources(\$res);

         //customize resource operations here
     }
}

PHP;
         $file_path = path_join([$module_base, $name.".php"]);

         file_put_contents($file_path, $content);
     }
}
