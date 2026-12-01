<?php
namespace SaQle\Build\Commands;

use SaQle\Core\Support\Cli;
use SaQle\Console\{
     Command, 
     CommandContext
};
use SaQle\Console\Signature\Signature;

class Install extends Command {

     public function signature(): Signature {
         return Signature::make();
     }

     public function handle(CommandContext $context) : int {
         Cli::print("Installing SaQle...\n");

         //create a .env file
         new MakeEnv()->handle($context);

         //build the project
         new BuildProject()->handle($context);

         Cli::print("Saqle installation complete!\n");
         Cli::print("Update environmental configurations in Env/Development/.env to finish your setup");
         Cli::print("\n");
         Cli::print("Enjoy SaQle. Send your feedback to wycliffomondiotieno@gmail.com\n");

         return 0;
     }
}
