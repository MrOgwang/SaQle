<?php

declare(strict_types=1);

namespace SaQle\Build\Commands;

use SaQle\Console\{
    Command,
    CommandContext
};

use SaQle\Console\Signature\Signature;
use SaQle\DevServer\DevServer;

class Dev extends Command {
     public function signature(): Signature {
         return Signature::make();
     }

     public function handle(CommandContext $context): int {
         
         $server = new DevServer(getcwd(), '127.0.0.1', 8000);

         return $server->run();
     }
}
